<?php

declare(strict_types=1);

use yii\leap\rules\Change;
use yii\leap\rules\condition\ArgumentContains;
use yii\leap\rules\condition\ArgumentCount;
use yii\leap\rules\condition\ArgumentIn;
use yii\leap\rules\condition\ArgumentMatches;
use yii\leap\rules\condition\ArgumentNotArray;
use yii\leap\rules\condition\ArgumentStaticClosure;
use yii\leap\rules\condition\ArrayKey;
use yii\leap\rules\condition\ComboNotUniqueRewritable;
use yii\leap\rules\condition\ExactClass;
use yii\leap\rules\condition\IncompatibleSignature;
use yii\leap\rules\condition\NotPublic;
use yii\leap\rules\condition\OnlyThrows;
use yii\leap\rules\condition\OptionAbsent;
use yii\leap\rules\condition\OptionArrayCount;
use yii\leap\rules\condition\OptionConstant;
use yii\leap\rules\condition\OptionLiteral;
use yii\leap\rules\condition\OptionValue;
use yii\leap\rules\condition\OtherOption;
use yii\leap\rules\condition\OtherOptionEmpty;
use yii\leap\rules\condition\ParameterNotNamed;
use yii\leap\rules\condition\ParentInheritsMethod;
use yii\leap\rules\condition\WithoutParentCall;
use yii\leap\rules\Context;
use yii\leap\rules\Detection;

use function strrpos;
use function substr;

/*
 * Registry of the upgrade changes that the PHPStan rules of `extension.neon` report, read by
 * `yii\leap\rules\Registry`.
 *
 * Each entry names the inventory rows it implements (`D*`, `A*`, `F*`, `M*`, `N*`, `R*`, `S9.*`, `H*`, `C*` and `AR*`
 * from the Yii 22.0 inventory, `V20*` from the Yii 2.0.x inventory), the framework symbol, the contexts at which it is
 * reported, the release from which the change applies, and the message and tip of the finding. An entry with a `set`
 * reports only code that the set rewrites when its `setConditions` hold, and otherwise its own tip. The entries are
 * grouped by symbol kind and ordered by release.
 */
$callContexts = [Context::Call, Context::NullsafeCall, Context::StaticCall];
$allClassContexts = [
    Context::New,
    Context::Extends,
    Context::Implements,
    Context::Instanceof,
    Context::Catch,
    Context::Type,
    Context::ClassConstant,
    Context::StaticAccess,
    Context::ClassString,
    Context::Import,
    Context::ClassItem,
];

$detections = [
    // Methods.
    new Detection(
        id: 'D01',
        class: 'yii\BaseYii',
        member: 'trace',
        contexts: [Context::StaticCall],
        release: '2.0.14',
        change: Change::RemovedMethod,
        message: 'deprecated since Yii 2.0.14 in favor of Yii::debug() and removed in Yii 22.0.',
        tip: 'Call Yii::debug() instead; it takes the same arguments.',
        set: 'YII_2_0_14',
    ),
    new Detection(
        id: 'D01',
        class: 'yii\BaseYii',
        member: 'trace',
        contexts: [Context::Callable],
        release: '2.0.14',
        change: Change::RemovedMethod,
        message: 'deprecated since Yii 2.0.14 in favor of Yii::debug() and removed in Yii 22.0.',
        tip: 'Name debug() in the callable instead; it takes the same arguments.',
    ),
];

foreach (['mget' => 'multiGet', 'mset' => 'multiSet', 'madd' => 'multiAdd'] as $alias => $method) {
    $detections[] = new Detection(
        id: match ($alias) {
            'mget' => 'D11',
            'mset' => 'D12',
            default => 'D13',
        },
        class: 'yii\caching\Cache',
        member: $alias,
        contexts: [Context::Call],
        release: '2.0.14',
        change: Change::RemovedMethod,
        message: "deprecated alias of $method() since Yii 2.0.7, removed in Yii 22.0.",
        tip: "Call $method() instead; it takes the same arguments.",
        receiver: 'yii\caching\CacheInterface',
        set: 'YII_2_0_14',
    );
    $detections[] = new Detection(
        id: match ($alias) {
            'mget' => 'D11',
            'mset' => 'D12',
            default => 'D13',
        },
        class: 'yii\caching\Cache',
        member: $alias,
        contexts: [Context::NullsafeCall, Context::StaticCall, Context::Callable],
        release: '2.0.14',
        change: Change::RemovedMethod,
        message: "deprecated alias of $method() since Yii 2.0.7, removed in Yii 22.0.",
        tip: "Call $method() instead; it takes the same arguments.",
    );
    $detections[] = new Detection(
        id: match ($alias) {
            'mget' => 'D11',
            'mset' => 'D12',
            default => 'D13',
        },
        class: 'yii\caching\Cache',
        member: $alias,
        contexts: [Context::MethodDeclaration],
        release: '2.0.14',
        change: Change::RemovedMethod,
        message: "overrides a deprecated alias of $method() (since Yii 2.0.7), removed in Yii 22.0; calls renamed to "
            . "$method() no longer reach it.",
        tip: "Move the logic into an override of $method().",
    );
}

$detections = [
    ...$detections,
    new Detection(
        id: 'D14',
        class: 'yii\caching\Dependency',
        member: 'getHasChanged',
        contexts: [Context::Call],
        release: '2.0.14',
        change: Change::RemovedMethod,
        message: 'deprecated alias of isChanged() since Yii 2.0.11, removed in Yii 22.0.',
        tip: 'Call isChanged() instead; it takes the same arguments.',
        receiver: 'yii\caching\Dependency',
        set: 'YII_2_0_14',
    ),
    new Detection(
        id: 'D14',
        class: 'yii\caching\Dependency',
        member: 'getHasChanged',
        contexts: [Context::NullsafeCall, Context::StaticCall, Context::Callable],
        release: '2.0.14',
        change: Change::RemovedMethod,
        message: 'deprecated alias of isChanged() since Yii 2.0.11, removed in Yii 22.0.',
        tip: 'Call isChanged() instead; it takes the same arguments.',
    ),
    new Detection(
        id: 'D14',
        class: 'yii\caching\Dependency',
        member: 'getHasChanged',
        contexts: [Context::MethodDeclaration],
        release: '2.0.14',
        change: Change::RemovedMethod,
        message: 'overrides a deprecated alias of isChanged() (since Yii 2.0.11), removed in Yii 22.0; isChanged() does '
            . 'not call it.',
        tip: 'Move the logic into an override of isChanged().',
    ),
];

foreach (
    [
        'buildHashCondition' => ['D21', 2, 'buildCondition(new \yii\db\conditions\HashCondition($condition), $params)'],
        'buildAndCondition' => ['D22', 3, 'buildCondition([$operator, ...$operands], $params)'],
        'buildNotCondition' => ['D23', 3, 'buildCondition([$operator, ...$operands], $params)'],
        'buildBetweenCondition' => ['D24', 3, 'buildCondition([$operator, ...$operands], $params)'],
        'buildInCondition' => ['D25', 3, 'buildCondition([$operator, ...$operands], $params)'],
        'buildLikeCondition' => ['D26', 3, 'buildCondition([$operator, ...$operands], $params)'],
        'buildExistsCondition' => ['D27', 3, 'buildCondition([$operator, ...$operands], $params)'],
        'buildSimpleCondition' => ['D28', 3, 'buildCondition([$operator, ...$operands], $params)'],
    ] as $method => [$id, $arguments, $replacement]
) {
    $detections[] = new Detection(
        id: $id,
        class: 'yii\db\QueryBuilder',
        member: $method,
        contexts: [Context::Call],
        release: '2.0.14',
        change: Change::RemovedMethod,
        message: 'deprecated since Yii 2.0.14 in favor of buildCondition() and removed in Yii 22.0.',
        tip: "Call $replacement instead.",
        set: 'YII_2_0_14',
        setConditions: [new ArgumentCount($arguments)],
    );
    $detections[] = new Detection(
        id: $id,
        class: 'yii\db\QueryBuilder',
        member: $method,
        contexts: [Context::NullsafeCall, Context::StaticCall],
        release: '2.0.14',
        change: Change::RemovedMethod,
        message: 'deprecated since Yii 2.0.14 in favor of buildCondition() and removed in Yii 22.0.',
        tip: "Call $replacement instead.",
    );
    $detections[] = new Detection(
        id: $id,
        class: 'yii\db\QueryBuilder',
        member: $method,
        contexts: [Context::MethodDeclaration],
        release: '2.0.14',
        change: Change::RemovedMethod,
        message: 'overrides a method deprecated since Yii 2.0.14 and removed in Yii 22.0; the query builder builds '
            . 'conditions through condition classes and their builders.',
        tip: 'Move the logic into a condition builder registered with setExpressionBuilders().',
    );
}

$detections = [
    ...$detections,
    new Detection(
        id: 'D29',
        class: 'yii\db\mssql\QueryBuilder',
        member: 'isOldMssql',
        contexts: [Context::Call],
        release: '2.0.14',
        change: Change::RemovedMethod,
        message: 'deprecated since Yii 2.0.14 and removed in Yii 22.0, which supports SQL Server 2019 or later.',
        tip: "Compare the server version instead: version_compare(\$this->db->getSchema()->getServerVersion(), '11', "
            . "'<').",
        set: 'YII_2_0_14',
        setConditions: [new ArgumentCount(0)],
    ),
    new Detection(
        id: 'D29',
        class: 'yii\db\mssql\QueryBuilder',
        member: 'isOldMssql',
        contexts: [Context::NullsafeCall, Context::StaticCall],
        release: '2.0.14',
        change: Change::RemovedMethod,
        message: 'deprecated since Yii 2.0.14 and removed in Yii 22.0, which supports SQL Server 2019 or later.',
        tip: "Compare the server version instead: version_compare(\$this->db->getSchema()->getServerVersion(), '11', "
            . "'<').",
    ),
    new Detection(
        id: 'D29, S9.09',
        class: 'yii\db\mssql\QueryBuilder',
        member: 'isOldMssql',
        contexts: [Context::MethodDeclaration],
        release: '2.0.14',
        change: Change::RemovedMethod,
        message: 'overrides a method deprecated since Yii 2.0.14 and removed in Yii 22.0 with the pagination branch it '
            . 'selects.',
        tip: 'Remove the override; Yii 22.0 always paginates with OFFSET and FETCH.',
    ),
    new Detection(
        id: 'D40',
        class: 'yii\web\User',
        member: 'getAuthManager',
        contexts: [Context::StaticCall],
        release: '2.0.14',
        change: Change::RemovedMethod,
        message: 'deprecated since Yii 2.0.9 in favor of getAccessChecker() and removed in Yii 22.0.',
        tip: 'Call Yii::$app->getAuthManager() instead, which the method returns.',
    ),
    new Detection(
        id: 'D40',
        class: 'yii\web\User',
        member: 'getAuthManager',
        contexts: [Context::MethodDeclaration],
        release: '2.0.14',
        change: Change::RemovedMethod,
        message: 'overrides a method deprecated since Yii 2.0.9 and removed in Yii 22.0, where can() calls '
            . 'getAccessChecker() only.',
        tip: 'Override getAccessChecker() instead; it may return any yii\rbac\CheckAccessInterface.',
    ),
    new Detection(
        id: 'V2014-07',
        class: 'yii\db\ActiveQueryTrait',
        member: 'createModels',
        contexts: [Context::MethodDeclaration],
        release: '2.0.14',
        change: Change::ChangedBehavior,
        message: 'since Yii 2.0.14, createModels() no longer applies indexBy; Query::populate() indexes the models.',
        tip: 'Leave indexing to populate(), or index by $this->indexBy in the override.',
    ),
    new Detection(
        id: 'V2014-07',
        class: 'yii\db\ActiveQuery',
        member: 'populate',
        contexts: [Context::MethodDeclaration],
        release: '2.0.14',
        change: Change::ChangedBehavior,
        message: 'since Yii 2.0.14, createModels() returns a plain list and Query::populate() applies indexBy.',
        tip: 'Call parent::populate(), or index the models by $this->indexBy in the override.',
    ),
    new Detection(
        id: 'V2016-C08',
        class: 'yii\db\ActiveQuery',
        member: 'getTableNameAndAlias',
        contexts: [Context::MethodDeclaration],
        release: '2.0.16',
        change: Change::MemberCollision,
        message: 'Yii 2.0.16 makes the private framework method of this name protected, so this method overrides it, '
            . 'or is a fatal error when private.',
        tip: 'Rename the method, or make it a compatible override of the framework method.',
    ),
    new Detection(
        id: 'V2016-C08',
        class: 'yii\db\Command',
        member: 'logQuery',
        contexts: [Context::MethodDeclaration],
        release: '2.0.16',
        change: Change::MemberCollision,
        message: 'Yii 2.0.16 makes the private framework method of this name protected, so this method overrides it, '
            . 'or is a fatal error when private.',
        tip: 'Rename the method, or make it a compatible override of the framework method.',
    ),
    new Detection(
        id: 'V2017-01',
        class: 'yii\web\DbSession',
        member: 'writeSession',
        contexts: [Context::MethodDeclaration],
        release: '2.0.17',
        change: Change::ChangedBehavior,
        message: 'since Yii 2.0.17, close() composes the writeCallback fields into $fields, which writeSession() '
            . 'writes with the id and expiry.',
        tip: 'Write the precomputed $this->fields in the override, or call parent::writeSession().',
    ),
    new Detection(
        id: 'V2017-01',
        class: 'yii\web\DbSession',
        member: 'close',
        contexts: [Context::MethodDeclaration],
        release: '2.0.17',
        change: Change::ChangedBehavior,
        message: 'since Yii 2.0.17, close() composes the writeCallback fields that writeSession() writes.',
        tip: 'Call parent::close() in the override.',
    ),
    new Detection(
        id: 'D18, V2021-02',
        class: 'yii\db\Query',
        member: 'getUniqueColumns',
        contexts: [...$callContexts, Context::MethodDeclaration],
        release: '2.0.21',
        change: Change::RemovedMethod,
        message: 'deprecated since Yii 2.0.21, no longer called by Query, and removed in Yii 22.0.',
        tip: 'Move the logic into the application class.',
    ),
    new Detection(
        id: 'D19, V2021-03',
        class: 'yii\db\Query',
        member: 'getUnaliasedColumnsFromSelect',
        contexts: [...$callContexts, Context::MethodDeclaration],
        release: '2.0.21',
        change: Change::RemovedMethod,
        message: 'deprecated since Yii 2.0.21, no longer called by Query, and removed in Yii 22.0.',
        tip: 'Move the logic into the application class.',
    ),
    new Detection(
        id: 'V2021-01',
        class: 'yii\db\Query',
        member: 'select',
        contexts: [Context::MethodDeclaration],
        release: '2.0.21',
        change: Change::ChangedBehavior,
        message: 'since Yii 2.0.21, select() and addSelect() store columns normalized and keyed by alias.',
        tip: 'Store columns as normalizeSelect() returns them, and re-test the code that reads $select.',
    ),
    new Detection(
        id: 'V2021-01',
        class: 'yii\db\Query',
        member: 'addSelect',
        contexts: [Context::MethodDeclaration],
        release: '2.0.21',
        change: Change::ChangedBehavior,
        message: 'since Yii 2.0.21, select() and addSelect() store columns normalized and keyed by alias.',
        tip: 'Store columns as normalizeSelect() returns them, and re-test the code that reads $select.',
    ),
    new Detection(
        id: 'V2016-C08',
        class: 'yii\rbac\DbManager',
        member: 'isEmptyUserId',
        contexts: [Context::MethodDeclaration],
        release: '2.0.26',
        change: Change::MemberCollision,
        message: 'Yii 2.0.26 makes the private framework method of this name protected, so this method overrides it, '
            . 'or is a fatal error when private.',
        tip: 'Rename the method, or make it a compatible override of the framework method.',
    ),
    new Detection(
        id: 'V2032-C01',
        class: 'yii\i18n\Formatter',
        member: 'formatNumber',
        contexts: [Context::MethodDeclaration],
        release: '2.0.32',
        change: Change::MemberCollision,
        message: 'Yii 2.0.32 makes the private framework method of this name protected, so this method overrides it, '
            . 'or is a fatal error when private.',
        tip: 'Rename the method, or make it a compatible override of the framework method.',
    ),
    new Detection(
        id: 'V2032-C02, V2033-02',
        class: 'yii\web\UploadedFile',
        member: 'deleteTempFile',
        contexts: [...$callContexts, Context::MethodDeclaration],
        release: '2.0.33',
        change: Change::RemovedMethod,
        message: 'existed only in Yii 2.0.32; Yii 2.0.33 removes it again.',
        tip: 'Remove the call or override; the framework neither declares nor calls the method.',
    ),
    new Detection(
        id: 'V2032-C02, V2033-02',
        class: 'yii\web\UploadedFile',
        member: 'isUploadedFile',
        contexts: [...$callContexts, Context::MethodDeclaration],
        release: '2.0.33',
        change: Change::RemovedMethod,
        message: 'existed only in Yii 2.0.32; Yii 2.0.33 removes it again.',
        tip: 'Remove the call or override; the framework neither declares nor calls the method.',
    ),
    new Detection(
        id: 'V2033-01',
        class: 'yii\helpers\BaseArrayHelper',
        member: 'filter',
        contexts: [Context::StaticCall],
        release: '2.0.33',
        change: Change::ChangedBehavior,
        message: 'since Yii 2.0.33, filters with three or more key levels keep only the matching nested keys.',
        tip: 'Re-test the result: Yii 2.0.32 and earlier returned the whole second-level value for such filters.',
        conditions: [new ArgumentContains(1, '/\.[^.]*\./')],
        declaredBy: 'yii\helpers\BaseArrayHelper',
    ),
    new Detection(
        id: 'V2036-04',
        class: 'yii\base\DynamicModel',
        member: 'addRule',
        contexts: [Context::Call, Context::NullsafeCall],
        release: '2.0.36',
        change: Change::ChangedBehavior,
        message: 'since Yii 2.0.36, inline validators bind closures to the model, which fails for a static closure.',
        tip: 'Remove the static modifier from the closure.',
        conditions: [new ArgumentStaticClosure(1)],
        declaredBy: 'yii\base\DynamicModel',
    ),
    new Detection(
        id: 'V2036-04',
        class: 'yii\validators\Validator',
        member: 'createValidator',
        contexts: [Context::StaticCall],
        release: '2.0.36',
        change: Change::ChangedBehavior,
        message: 'since Yii 2.0.36, inline validators bind closures to the model, which fails for a static closure.',
        tip: 'Remove the static modifier from the closure.',
        conditions: [new ArgumentStaticClosure(0)],
        declaredBy: 'yii\validators\Validator',
    ),
    new Detection(
        id: 'V2036-05',
        class: 'yii\base\Controller',
        member: 'init',
        contexts: [Context::MethodDeclaration],
        release: '2.0.36',
        change: Change::ChangedBehavior,
        message: 'since Yii 2.0.36, yii\base\Controller::init() resolves the request and response components, and '
            . 'this override does not call parent::init().',
        tip: 'Call parent::init() at the start of the method.',
        conditions: [new WithoutParentCall()],
        set: 'YII_2_0_36',
        setConditions: [new ParentInheritsMethod('yii\base\Controller'), new WithoutParentCall(true)],
    ),
    new Detection(
        id: 'V2037-01',
        class: 'yii\db\Exception',
        member: 'getCode',
        contexts: [Context::IntegerComparison],
        release: '2.0.37',
        change: Change::ChangedBehavior,
        message: 'since Yii 2.0.37, the code is the SQLSTATE string of PDO (also for prepare and connect errors from '
            . 'Yii 2.0.46), which never equals an integer in a strict comparison.',
        tip: "Compare with the SQLSTATE string, such as '23000'.",
        declaredBy: 'Exception',
    ),
    new Detection(
        id: 'V2041-01',
        class: 'yii\web\IdentityInterface',
        member: 'getAuthKey',
        contexts: [Context::MethodDeclaration],
        release: '2.0.41',
        change: Change::ChangedBehavior,
        message: 'since Yii 2.0.41, User::switchIdentity() stores the auth key in the session, so a login with sessions '
            . 'throws here.',
        tip: 'Return the auth key, or null to skip the session check, instead of throwing.',
        conditions: [new OnlyThrows()],
    ),
    new Detection(
        id: 'V2044-02',
        class: 'yii\caching\Cache',
        member: 'multiSet',
        contexts: [Context::Call, Context::NullsafeCall],
        release: '2.0.44',
        change: Change::ChangedBehavior,
        message: 'since Yii 2.0.44, a call without $duration uses Cache::$defaultDuration instead of 0 (no expiry).',
        tip: 'Pass 0 as the duration to keep the items without expiry.',
        conditions: [new ArgumentCount(1)],
        declaredBy: 'yii\caching\Cache',
    ),
    new Detection(
        id: 'V2044-02',
        class: 'yii\caching\Cache',
        member: 'mset',
        contexts: [Context::Call, Context::NullsafeCall],
        release: '2.0.44',
        change: Change::ChangedBehavior,
        message: 'since Yii 2.0.44, a call without $duration uses Cache::$defaultDuration instead of 0 (no expiry).',
        tip: 'Pass 0 as the duration to keep the items without expiry.',
        conditions: [new ArgumentCount(1)],
    ),
    new Detection(
        id: 'D04, V2053-01',
        class: 'yii\base\ErrorHandler',
        member: 'convertExceptionToError',
        contexts: [...$callContexts, Context::Callable],
        release: '2.0.53',
        change: Change::RemovedMethod,
        message: 'deprecated since Yii 2.0.53 and removed in Yii 22.0.',
        tip: 'Throw the exception instead, for example throw $e; in the catch block of __toString() (PHP 7.4 or later).',
    ),
    new Detection(
        id: 'D07, V2055-01',
        class: 'yii\base\Security',
        member: 'shouldUseLibreSSL',
        contexts: [...$callContexts, Context::MethodDeclaration],
        release: '2.0.55',
        change: Change::RemovedMethod,
        message: 'deprecated since Yii 2.0.55, no longer used by the framework, and removed in Yii 22.0.',
        tip: 'Remove the call or override; there is no replacement.',
    ),
    new Detection(
        id: 'D08, V2055-02',
        class: 'yii\base\Security',
        member: 'generateSalt',
        contexts: [...$callContexts, Context::MethodDeclaration],
        release: '2.0.55',
        change: Change::RemovedMethod,
        message: 'deprecated since Yii 2.0.55, no longer used by the framework, and removed in Yii 22.0.',
        tip: 'Use generatePasswordHash() or password_hash(); Yii no longer generates salts.',
    ),
    new Detection(
        id: 'V2056-09',
        class: 'yii\validators\FileValidator',
        member: 'checkExtensionByMimeType',
        contexts: [Context::ClassConfig, Context::NewConfig, Context::ValidatorRule],
        release: '2.0.56',
        change: Change::ChangedBehavior,
        message: 'from Yii 2.0.56, true without extensions compares the file extension with the MIME type of the '
            . 'content; earlier releases skipped the check.',
        tip: 'Remove the option to keep skipping the check, or keep it to reject files whose extension and content '
            . 'differ.',
        conditions: [new OptionValue([true]), new OtherOptionEmpty('extensions')],
    ),
    new Detection(
        id: 'V2056-C02',
        class: 'yii\BaseYii',
        member: 't',
        contexts: [Context::StaticCall],
        release: '2.0.56',
        change: Change::ChangedBehavior,
        message: 'from Yii 2.0.56, PhpMessageSource rejects categories with .. segments, absolute paths or stream '
            . 'wrappers with an InvalidArgumentException.',
        tip: 'Rename the category, or map it to a file through PhpMessageSource::$fileMap.',
        conditions: [
            new ArgumentMatches(0, '~(?:^|[/\\\\])\.\.(?:[/\\\\]|$)|^[/\\\\]|^[A-Za-z]:[/\\\\]|^[A-Za-z][A-Za-z0-9+.\-]*://~'),
        ],
        declaredBy: 'yii\BaseYii',
    ),
    new Detection(
        id: 'A01, P08',
        class: 'yii\BaseYii',
        member: 'autoload',
        contexts: [...$callContexts, Context::Callable],
        release: '22.0',
        change: Change::RemovedMethod,
        message: 'removed in Yii 22.0, where Composer is the only class autoloader.',
        tip: 'Remove the call or callable; Composer\'s vendor/autoload.php loads the classes.',
    ),
    new Detection(
        id: 'H03',
        class: 'yii\base\ErrorHandler',
        member: 'handleHhvmError',
        contexts: [...$callContexts, Context::Callable, Context::MethodDeclaration],
        release: '22.0',
        change: Change::RemovedMethod,
        message: 'removed in Yii 22.0 with the HHVM support.',
        tip: 'Remove the call, callable or override.',
    ),
    new Detection(
        id: 'S9.08',
        class: 'yii\db\mysql\Schema',
        member: 'isOldMysql',
        contexts: [...$callContexts, Context::MethodDeclaration],
        release: '22.0',
        change: Change::RemovedMethod,
        message: 'removed in Yii 22.0, which supports MySQL 8.0 and MariaDB 10.6 or later only.',
        tip: 'Remove the call or override and the legacy branch it selects.',
    ),
];

foreach (['oldBuildOrderByAndLimit', 'newBuildOrderByAndLimit', 'getAllColumnNames'] as $method) {
    $detections[] = new Detection(
        id: 'S9.09',
        class: 'yii\db\mssql\QueryBuilder',
        member: $method,
        contexts: [...$callContexts, Context::MethodDeclaration],
        release: '22.0',
        change: Change::RemovedMethod,
        message: 'removed in Yii 22.0, which always paginates with OFFSET and FETCH.',
        tip: 'Rewrite the customization against buildOrderByAndLimit() and remove the call or override.',
    );
}

foreach (['mssql', 'mysql', 'oci', 'pgsql'] as $driver) {
    $detections[] = new Detection(
        id: 'S9.03',
        class: "yii\\db\\$driver\\Schema",
        member: 'resolveTableNames',
        contexts: [...$callContexts, Context::MethodDeclaration],
        release: '22.0',
        change: Change::RemovedMethod,
        message: 'removed in Yii 22.0, where loadTableSchema() calls resolveTableName($name) instead.',
        tip: 'Move the customization into resolveTableName($name), which returns a new TableSchema and on Yii 22.0 '
            . 'also feeds constraint loading.',
    );
}

$detections = [
    ...$detections,
    new Detection(
        id: 'M05',
        class: 'yii\db\conditions\InConditionBuilder',
        member: 'getRawValuesFromTraversableObject',
        contexts: [...$callContexts, Context::MethodDeclaration],
        release: '22.0',
        change: Change::RemovedMethod,
        message: 'removed in Yii 22.0, where InCondition normalizes Traversable values to arrays.',
        tip: 'Remove the call or override; InCondition::getValues() returns arrays on Yii 22.0.',
    ),
    new Detection(
        id: 'M02',
        class: 'yii\base\Action',
        member: 'runWithParams',
        contexts: $callContexts,
        release: '22.0',
        change: Change::ChangedSignature,
        message: 'Yii 22.0 declares the parameter as array $params, so this argument, which is not an array, throws a '
            . 'TypeError.',
        tip: 'Pass the action parameters as an array.',
        conditions: [new ArgumentNotArray(0)],
        declaredBy: 'yii\base\Action',
    ),
    new Detection(
        id: 'M04',
        class: 'yii\db\conditions\InCondition',
        member: 'fromArrayDefinition',
        contexts: [Context::MethodDeclaration],
        release: '22.0',
        change: Change::ChangedSignature,
        message: 'incompatible with fromArrayDefinition($operator, $operands): static, which Yii 22.0 declares.',
        tip: 'Declare the return type static (PHP 8.0 or later), which is also valid on Yii 2.0.x.',
        conditions: [new IncompatibleSignature(2)],
    ),
    new Detection(
        id: 'N02, X08',
        class: 'yii\captcha\Captcha',
        member: 'getClientOptions',
        contexts: [Context::MethodDeclaration],
        release: '22.0',
        change: Change::ChangedSignature,
        message: 'Yii 22.0 declares Captcha::getClientOptions() public, so a protected override is a fatal error.',
        tip: 'Declare the method public.',
        conditions: [new NotPublic()],
        set: 'YII_22',
    ),
    new Detection(
        id: 'AR03',
        class: 'yii\filters\AccessRule',
        member: 'matchController',
        contexts: [Context::MethodDeclaration],
        release: '22.0',
        change: Change::ChangedBehavior,
        message: 'on Yii 22.0, the method receives null for a standalone action, which a rule with controllers does not '
            . 'match.',
        tip: 'Handle a null controller in the override.',
    ),
    new Detection(
        id: 'M08',
        class: 'yii\db\Query',
        member: 'populate',
        contexts: [Context::MethodDeclaration],
        release: '22.0',
        change: Change::ChangedSignature,
        message: 'Yii 22.0 passes the query connection as the second argument, which this override receives in '
            . 'another parameter.',
        tip: 'Insert a $db = null parameter at that position, forward it to the parent, and move the other '
            . 'parameters after it.',
        conditions: [new ParameterNotNamed(1, 'db')],
    ),
    new Detection(
        id: 'M08',
        class: 'yii\db\ActiveQueryTrait',
        member: 'createModels',
        contexts: [Context::MethodDeclaration],
        release: '22.0',
        change: Change::ChangedSignature,
        message: 'Yii 22.0 passes the query connection as the second argument, which this override receives in '
            . 'another parameter.',
        tip: 'Insert a $db = null parameter at that position, forward it to the parent, and move the other '
            . 'parameters after it.',
        conditions: [new ParameterNotNamed(1, 'db')],
    ),
    new Detection(
        id: 'M08',
        class: 'yii\db\ActiveRecord',
        member: 'populateRecord',
        contexts: [Context::MethodDeclaration],
        release: '22.0',
        change: Change::ChangedSignature,
        message: 'Yii 22.0 passes the query connection as the third argument, which this override receives in '
            . 'another parameter.',
        tip: 'Insert a $db = null parameter at that position, forward it to the parent, and move the other '
            . 'parameters after it.',
        conditions: [new ParameterNotNamed(2, 'db')],
    ),
    new Detection(
        id: 'M08',
        class: 'yii\db\ActiveRecord',
        member: 'getTableSchema',
        contexts: [Context::MethodDeclaration],
        release: '22.0',
        change: Change::ChangedSignature,
        message: 'Yii 22.0 passes the query connection as the first argument, which this override receives in '
            . 'another parameter.',
        tip: 'Insert a $db = null parameter at that position, forward it to the parent, and move the other '
            . 'parameters after it.',
        conditions: [new ParameterNotNamed(0, 'db')],
    ),
];

foreach (
    [
        ['yii\widgets\ActiveForm', 'getClientOptions'],
        ['yii\widgets\ActiveField', 'getClientOptions'],
        ['yii\validators\Validator', 'clientValidateAttribute'],
        ['yii\captcha\Captcha', 'registerClientScript'],
        ['yii\captcha\Captcha', 'getClientOptions'],
        ['yii\captcha\CaptchaValidator', 'getClientOptions'],
    ] as [$class, $method]
) {
    $detections[] = new Detection(
        id: 'F09',
        class: $class,
        member: $method,
        contexts: [Context::MethodDeclaration],
        release: '22.0',
        change: Change::ChangedBehavior,
        message: 'Yii 22.0 delegates client scripts to the clientScript strategy (yiisoft/yii2-jquery); without one, '
            . 'no client script runs and the framework method returns no options or script.',
        tip: 'Move the client-side logic into a client script strategy, and re-test the parent:: calls.',
    );
}

foreach (
    [
        ['M07', 'buildFkClause', 3, 'buildFkClause($delete = \'\', $update = \'\', $mssqlCascadeAllowed = true): string'],
        ['M07', 'isMSSQL', 0, 'isMSSQL(): bool'],
        ['M07', 'isOracle', 0, 'isOracle(): bool'],
        ['M07', 'getAuthManager', 0, 'getAuthManager(): \yii\rbac\DbManager'],
    ] as [$id, $method, $parameters, $signature]
) {
    $migrations = $method === 'getAuthManager'
        ? [
            'm140506_102106_rbac_init',
            'm170907_052038_rbac_add_index_on_auth_assignment_user_id',
            'm180523_151638_rbac_updates_indexes_without_prefix',
        ]
        : ['m140506_102106_rbac_init'];

    foreach ($migrations as $migration) {
        $detections[] = new Detection(
            id: $id,
            class: $migration,
            member: $method,
            contexts: [Context::MethodDeclaration],
            release: '22.0',
            change: Change::ChangedSignature,
            message: 'incompatible with the native signature that Yii 22.0 declares in the RBAC migration.',
            tip: "Declare it as $signature; the signature is also valid on Yii 2.0.x.",
            conditions: [
                new IncompatibleSignature($parameters, substr($signature, (int) strrpos($signature, ': ') + 2)),
            ],
        );
    }
}

$collectionSignatures = [
    'getIterator' => [0, 'getIterator(): \Traversable'],
    'count' => [0, 'count(): int'],
    'offsetExists' => [1, 'offsetExists($name): bool'],
    'offsetGet' => [1, 'offsetGet($name): mixed'],
    'offsetSet' => [2, 'offsetSet($name, $value): void'],
    'offsetUnset' => [1, 'offsetUnset($name): void'],
];

foreach (
    [
        'yii\web\CookieCollection' => $collectionSignatures,
        'yii\web\HeaderCollection' => $collectionSignatures,
        'yii\web\Session' => $collectionSignatures,
        'yii\web\SessionHandler' => [
            'gc' => [1, 'gc($max_lifetime): int|false'],
            'read' => [1, 'read($id): string|false'],
        ],
        'yii\web\SessionIterator' => [
            'rewind' => [0, 'rewind(): void'],
            'key' => [0, 'key(): mixed'],
            'current' => [0, 'current(): mixed'],
            'next' => [0, 'next(): void'],
            'valid' => [0, 'valid(): bool'],
        ],
    ] as $class => $signatures
) {
    foreach ($signatures as $method => [$parameters, $signature]) {
        $detections[] = new Detection(
            id: 'N27',
            class: $class,
            member: $method,
            contexts: [Context::MethodDeclaration],
            release: '22.0',
            change: Change::ChangedSignature,
            message: 'incompatible with the native return type that Yii 22.0 declares on this method.',
            tip: "Declare it as $signature; the return type is also valid on Yii 2.0.x.",
            conditions: [
                new IncompatibleSignature($parameters, substr($signature, (int) strrpos($signature, ': ') + 2)),
            ],
        );
    }
}

foreach (
    [
        'M07' => [
            'yii\rbac\DbManager' => [
                'requiresSoftCascade',
                'removeItemManualCascade',
                'removeItemSoftCascade',
                'updateItemSoftCascade',
                'updateItemManualCascade',
                'updateRuleManualCascade',
                'removeRuleManualCascade',
                'removeAllItemsManualCascade',
                'removeAllItemsSoftCascade',
                'removeAllRulesManualCascade',
            ],
        ],
        'N17' => [
            'yii\base\Action' => ['getModule', 'setModule', 'resolveStandaloneParams'],
            'yii\base\Module' => ['runMappedAction', 'createStandaloneAction', 'runStandaloneAction'],
            'yii\web\Controller' => ['bindActionParamsToCallable'],
            'yii\data\Pagination' => ['resolveRoute'],
            'yii\data\Sort' => ['resolveRoute'],
            'yii\helpers\BaseUrl' => ['resolveCurrentRoute'],
            'yii\log\Target' => ['formatMessageText'],
            'yii\validators\Validator' => ['getFormattedClientMessage'],
            'yii\db\ColumnSchema' => ['isType', 'defaultPhpTypecast'],
            'yii\db\QueryBuilder' => [
                'prepareUpsertSets',
                'buildUnionOrderByAndLimit',
                'concatUnionSql',
                'prepareSelectQuery',
            ],
            'yii\db\Schema' => ['resolveRawTableName'],
            'yii\db\mysql\QueryBuilder' => ['isMariaDb', 'buildOffsetFetch'],
            'yii\db\pgsql\QueryBuilder' => ['buildLimit'],
            'yii\web\View' => ['wrapReadyScript', 'wrapLoadScript'],
            'yii\widgets\ActiveField' => ['generateLabel'],
        ],
    ] as $id => $classes
) {
    foreach ($classes as $class => $methods) {
        foreach ($methods as $method) {
            $detections[] = new Detection(
                id: $id,
                class: $class,
                member: $method,
                contexts: [Context::MethodDeclaration],
                release: '22.0',
                change: Change::MemberCollision,
                message: "Yii 22.0 adds $class::$method(), which this method overrides; the framework calls it, and an "
                    . 'incompatible signature is a fatal error.',
                tip: 'Rename the method, or align it with the Yii 22.0 method if it is meant to override it.',
            );
        }
    }
}

$detections = [
    ...$detections,
    new Detection(
        id: 'F10',
        class: 'yii\web\View',
        member: 'registerJs',
        contexts: [Context::Call, Context::NullsafeCall],
        release: '22.0',
        change: Change::ChangedBehavior,
        message: 'Yii 22.0 no longer registers jQuery for POS_READY and POS_LOAD scripts, which it wraps in '
            . 'DOMContentLoaded and load listeners, and this script uses jQuery.',
        tip: 'Register yii\web\JqueryAsset for the view (or install yiisoft/yii2-jquery), or rewrite the script '
            . 'without jQuery.',
        conditions: [new ArgumentMatches(0, '/\bjQuery\b|\$\(|\$\./'), new ArgumentIn(1, [4, 5], true)],
        declaredBy: 'yii\web\View',
    ),
];

// Properties.
$detections = [
    ...$detections,
    new Detection(
        id: 'D06, V2014-B01',
        class: 'yii\base\Security',
        member: 'passwordHashStrategy',
        contexts: [Context::ClassConfig, Context::NewConfig, Context::ComponentConfig],
        release: '2.0.14',
        change: Change::RemovedProperty,
        message: 'ignored since Yii 2.0.7 and removed in Yii 22.0.',
        tip: 'Remove the option; generatePasswordHash() always uses password_hash().',
        set: 'YII_2_0_14',
        setConditions: [new OptionConstant()],
    ),
    new Detection(
        id: 'D09, V2014-16',
        class: 'yii\base\View',
        member: 'cacheStack',
        contexts: [Context::Fetch, Context::Assign],
        release: '2.0.14',
        change: Change::RemovedProperty,
        message: 'internal property deprecated since Yii 2.0.14 and removed in Yii 22.0.',
        tip: 'Use getDynamicContents(), pushDynamicContent() and popDynamicContent().',
    ),
    new Detection(
        id: 'D10, V2014-17',
        class: 'yii\base\View',
        member: 'dynamicPlaceholders',
        contexts: [Context::Fetch, Context::Assign],
        release: '2.0.14',
        change: Change::RemovedProperty,
        message: 'internal property deprecated since Yii 2.0.14; Yii 22.0 removes it, and element writes through the '
            . 'magic property no longer change the placeholders.',
        tip: 'Use getDynamicPlaceholders(), setDynamicPlaceholders() and addDynamicPlaceholder().',
    ),
    new Detection(
        id: 'D17, V2014-15, N03',
        class: 'yii\db\Connection',
        member: 'commandClass',
        contexts: [Context::ClassConfig, Context::NewConfig, Context::ComponentConfig],
        release: '2.0.14',
        change: Change::RemovedProperty,
        message: 'deprecated since Yii 2.0.14 in favor of commandMap and removed in Yii 22.0.',
        tip: 'Move the class into commandMap, keyed by driver name; a class for MSSQL must extend '
            . 'yii\db\mssql\Command on Yii 22.0.',
        set: 'YII_22',
        setConditions: [new OptionValue(['yii\db\Command']), new OptionLiteral()],
    ),
    new Detection(
        id: 'D17, V2014-15',
        class: 'yii\db\Connection',
        member: 'commandClass',
        contexts: [Context::Fetch, Context::Assign],
        release: '2.0.14',
        change: Change::RemovedProperty,
        message: 'deprecated since Yii 2.0.14 in favor of commandMap and removed in Yii 22.0.',
        tip: 'Use commandMap, keyed by driver name, instead.',
    ),
    new Detection(
        id: 'D20, V2014-06',
        class: 'yii\db\QueryBuilder',
        member: 'conditionBuilders',
        contexts: [Context::Fetch, Context::Assign, Context::PropertyDeclaration],
        release: '2.0.14',
        change: Change::RemovedProperty,
        message: 'unused since Yii 2.0.14 and removed in Yii 22.0; the query builder uses condition classes and '
            . 'expression builders.',
        tip: 'Register condition builders through setExpressionBuilders() or override defaultExpressionBuilders().',
    ),
];

foreach (
    [
        ['D30, V2014-27', 'yii\db\mysql\ColumnSchema', 'disableJsonSupport', 'JSON support'],
        ['D31, V2014-28', 'yii\db\pgsql\ColumnSchema', 'disableJsonSupport', 'JSON support'],
        ['D32, V2014-29', 'yii\db\pgsql\ColumnSchema', 'disableArraySupport', 'array support'],
    ] as [$id, $class, $property, $support]
) {
    $detections[] = new Detection(
        id: $id,
        class: $class,
        member: $property,
        contexts: [Context::ClassConfig, Context::NewConfig],
        release: '2.0.14.1',
        change: Change::RemovedProperty,
        message: "deprecated since Yii 2.0.14.1 and removed in Yii 22.0, which always enables $support.",
        tip: "Remove the option and make the code accept the decoded values that $support returns.",
        set: 'YII_22',
        setConditions: [new OptionValue([false]), new OptionLiteral()],
    );
}

$detections = [
    ...$detections,
    new Detection(
        id: 'D33, V2014-30',
        class: 'yii\db\pgsql\ColumnSchema',
        member: 'deserializeArrayColumnToArrayExpression',
        contexts: [Context::ClassConfig, Context::NewConfig],
        release: '2.0.14.1',
        change: Change::RemovedProperty,
        message: 'deprecated since Yii 2.0.14.1 and removed in Yii 22.0, which returns array columns as PHP arrays.',
        tip: 'Remove the option and make the code accept PHP arrays instead of ArrayExpression objects.',
        set: 'YII_22',
        setConditions: [new OptionValue([false]), new OptionLiteral()],
    ),
    new Detection(
        id: 'D36, V2014-B09',
        class: 'yii\validators\UniqueValidator',
        member: 'comboNotUnique',
        contexts: [Context::ClassConfig, Context::ValidatorRule],
        release: '2.0.14',
        change: Change::RemovedProperty,
        message: 'deprecated since Yii 2.0.10 in favor of message and removed in Yii 22.0.',
        tip: 'Rename the option to message when targetAttribute has several attributes; otherwise remove it.',
        set: 'YII_2_0_14',
        setConditions: [new ExactClass('yii\validators\UniqueValidator'), new ComboNotUniqueRewritable()],
    ),
    new Detection(
        id: 'D36, V2014-B09',
        class: 'yii\validators\UniqueValidator',
        member: 'comboNotUnique',
        contexts: [Context::NewConfig, Context::Fetch, Context::Assign],
        release: '2.0.14',
        change: Change::RemovedProperty,
        message: 'deprecated since Yii 2.0.10 in favor of message and removed in Yii 22.0.',
        tip: 'Use message when targetAttribute has several attributes; otherwise remove the option.',
    ),
    new Detection(
        id: 'V2017-01, X14',
        class: 'yii\web\DbSession',
        member: 'fields',
        contexts: [Context::PropertyDeclaration],
        release: '2.0.17',
        change: Change::MemberCollision,
        message: 'Yii 2.0.17 adds the protected property DbSession::$fields, which close() and writeSession() use.',
        tip: 'Rename the property.',
    ),
    new Detection(
        id: 'V2021-01',
        class: 'yii\db\Query',
        member: 'select',
        contexts: [Context::Fetch],
        release: '2.0.21',
        change: Change::ChangedBehavior,
        message: "since Yii 2.0.21, the property holds normalized columns keyed by alias, such as ['id' => 'id'].",
        tip: 'Read the columns by alias key or by value; do not expect a plain list.',
        declaredBy: 'yii\db\Query',
    ),
    new Detection(
        id: 'V2035-01',
        class: 'yii\validators\ExistValidator',
        member: 'targetClass',
        contexts: [Context::EachRule],
        release: '2.0.35',
        change: Change::ChangedBehavior,
        message: 'since Yii 2.0.35, the each validator validates every value on a DynamicModel, so an exist rule '
            . 'without targetClass queries the DynamicModel class.',
        tip: "Set 'targetClass' to the model class, such as static::class, and 'targetAttribute'.",
        conditions: [new OptionAbsent()],
    ),
    new Detection(
        id: 'V2036-06',
        class: 'yii\base\Controller',
        member: 'request',
        contexts: [Context::PropertyDeclaration],
        release: '2.0.36',
        change: Change::MemberCollision,
        message: 'Yii 2.0.36 adds Controller::$request, which init() resolves to the request component.',
        tip: 'Rename the property, or remove it and use the inherited one.',
    ),
    new Detection(
        id: 'V2036-06',
        class: 'yii\base\Controller',
        member: 'response',
        contexts: [Context::PropertyDeclaration],
        release: '2.0.36',
        change: Change::MemberCollision,
        message: 'Yii 2.0.36 adds Controller::$response, which init() resolves to the response component.',
        tip: 'Rename the property, or remove it and use the inherited one.',
    ),
    new Detection(
        id: 'V2038-C02',
        class: 'yii\rbac\DbManager',
        member: 'checkAccessAssignments',
        contexts: [Context::PropertyDeclaration],
        release: '2.0.38',
        change: Change::MemberCollision,
        message: 'Yii 2.0.38 adds the protected property DbManager::$checkAccessAssignments, which caches assignments.',
        tip: 'Rename the property.',
    ),
    new Detection(
        id: 'V2043-03, X11',
        class: 'yii\db\ColumnSchemaBuilder',
        member: 'categoryMap',
        contexts: [Context::Assign],
        release: '2.0.43',
        change: Change::ChangedBehavior,
        message: 'since Yii 2.0.43, the assignment sets the static $typeCategoryMap for every column schema builder.',
        tip: 'Override getTypeCategory() in a subclass to change the category of one builder.',
    ),
    new Detection(
        id: 'V2043-03, X11',
        class: 'yii\db\ColumnSchemaBuilder',
        member: 'categoryMap',
        contexts: [Context::PropertyDeclaration],
        release: '2.0.43',
        change: Change::ChangedBehavior,
        message: 'since Yii 2.0.43, only getTypeCategory() reads a redeclared $categoryMap; getCategoryMap() and the '
            . 'column schema typecasting use the static $typeCategoryMap.',
        tip: 'Extend the static $typeCategoryMap or override getTypeCategory() instead.',
    ),
    new Detection(
        id: 'D35, V2046-02',
        class: 'yii\log\FileTarget',
        member: 'rotateByCopy',
        contexts: [Context::ClassConfig, Context::NewConfig],
        release: '2.0.46',
        change: Change::RemovedProperty,
        message: 'ignored since Yii 2.0.46, which always rotates by copy, and removed in Yii 22.0.',
        tip: 'Remove the option.',
        set: 'YII_2_0_46',
        setConditions: [new OptionConstant()],
    ),
];

foreach (['yii\validators\UniqueValidator', 'yii\validators\ExistValidator'] as $class) {
    $detections[] = new Detection(
        id: 'V2046-03',
        class: $class,
        member: 'targetAttribute',
        contexts: [Context::ClassConfig, Context::NewConfig, Context::ValidatorRule],
        release: '2.0.46',
        change: Change::ChangedBehavior,
        message: 'since Yii 2.0.46, a rule with several target attributes is skipped when one of them already has an '
            . 'error.',
        tip: "Set 'skipOnError' => false to validate regardless, as before.",
        conditions: [new OptionArrayCount(2), new OtherOption('skipOnError', [false], false)],
    );
}

$detections = [
    ...$detections,
    new Detection(
        id: 'V2048-C01',
        class: 'yii\web\View',
        member: 'isPageEnded',
        contexts: [Context::PropertyDeclaration],
        release: '2.0.48',
        change: Change::MemberCollision,
        message: 'Yii 2.0.48 adds the protected property View::$isPageEnded, which endPage() sets.',
        tip: 'Rename the property.',
    ),
    new Detection(
        id: 'D39, V2056-06',
        class: 'yii\web\Session',
        member: '_forceRegenerateId',
        contexts: [Context::Fetch, Context::Assign],
        release: '2.0.56',
        change: Change::DeprecatedMember,
        message: 'deprecated since Yii 2.0.56 in favor of sessionIdExists(); Yii 22.0 keeps it.',
        tip: 'Override sessionIdExists() to reject unknown session ids instead.',
    ),
    new Detection(
        id: 'A02, P08',
        class: 'yii\BaseYii',
        member: 'classMap',
        contexts: [Context::Fetch, Context::Assign],
        release: '22.0',
        change: Change::RemovedProperty,
        message: 'removed in Yii 22.0, where Composer is the only class autoloader.',
        tip: 'Map application classes through autoload in composer.json; replace a framework class with a Composer '
            . 'classmap entry and exclude-from-classmap.',
    ),
    new Detection(
        id: 'N03',
        class: 'yii\db\Connection',
        member: 'commandMap',
        contexts: [Context::ClassConfig, Context::NewConfig, Context::ComponentConfig],
        release: '22.0',
        change: Change::ChangedBehavior,
        message: 'replaces the default map; Yii 22.0 maps the sqlsrv, mssql and dblib drivers to yii\db\mssql\Command '
            . 'and drops cubrid.',
        tip: 'Keep entries for the drivers the application uses; a class for MSSQL must extend yii\db\mssql\Command.',
    ),
    new Detection(
        id: 'N16',
        class: 'yii\base\InlineAction',
        member: 'actionMethod',
        contexts: [Context::PropertyDeclaration],
        release: '22.0',
        change: Change::ChangedSignature,
        message: "Yii 22.0 declares public string \$actionMethod = '', so a redeclaration without that type is a "
            . 'fatal error.',
        tip: "Remove the redeclaration, or declare it as public string \$actionMethod = '' on Yii 22.0.",
    ),
];

foreach (
    [
        'yii\base\Module' => ['actionMap', 'actionNamespace'],
        'yii\db\Query' => ['unionOrderBy', 'unionLimit', 'unionOffset'],
        'yii\db\Schema' => ['systemSchemaNames'],
        'yii\widgets\ActiveForm' => ['clientScript'],
        'yii\grid\GridView' => ['clientScript'],
        'yii\grid\CheckboxColumn' => ['clientScript'],
        'yii\captcha\Captcha' => ['clientScript'],
        'yii\captcha\CaptchaValidator' => ['clientScript'],
        'yii\validators\BooleanValidator' => ['clientScript'],
        'yii\validators\CompareValidator' => ['clientScript'],
        'yii\validators\EmailValidator' => ['clientScript'],
        'yii\validators\FileValidator' => ['clientScript'],
        'yii\validators\FilterValidator' => ['clientScript'],
        'yii\validators\ImageValidator' => ['clientScript'],
        'yii\validators\IpValidator' => ['clientScript'],
        'yii\validators\NumberValidator' => ['clientScript'],
        'yii\validators\RangeValidator' => ['clientScript'],
        'yii\validators\RegularExpressionValidator' => ['clientScript'],
        'yii\validators\RequiredValidator' => ['clientScript'],
        'yii\validators\StringValidator' => ['clientScript'],
        'yii\validators\TrimValidator' => ['clientScript'],
        'yii\validators\UrlValidator' => ['clientScript'],
    ] as $class => $properties
) {
    foreach ($properties as $property) {
        $detections[] = new Detection(
            id: $property === 'clientScript' ? 'N16, F07' : 'N16',
            class: $class,
            member: $property,
            contexts: [Context::PropertyDeclaration],
            release: '22.0',
            change: Change::MemberCollision,
            message: "Yii 22.0 adds the typed property $class::\$$property, which the framework reads; a "
                . 'redeclaration with another type or without one is a fatal error.',
            tip: 'Rename the property.',
        );
    }
}

// Classes.
$detections = [
    ...$detections,
    new Detection(
        id: 'D05, V2014-12',
        class: 'yii\base\InvalidParamException',
        member: '',
        contexts: [Context::New, Context::Extends],
        release: '2.0.14',
        change: Change::RemovedClass,
        message: 'deprecated since Yii 2.0.14 in favor of yii\base\InvalidArgumentException and removed in Yii 22.0.',
        tip: 'Use yii\base\InvalidArgumentException, which extends InvalidParamException on Yii 2.0.x.',
        set: 'YII_2_0_14',
    ),
    new Detection(
        id: 'D05, N01',
        class: 'yii\base\InvalidParamException',
        member: '',
        contexts: [Context::Catch, Context::Instanceof, Context::Type],
        release: '2.0.14',
        change: Change::RemovedClass,
        message: 'deprecated since Yii 2.0.14 in favor of yii\base\InvalidArgumentException and removed in Yii 22.0.',
        tip: 'Use yii\base\InvalidArgumentException once no code throws InvalidParamException any more.',
        set: 'YII_22',
    ),
    new Detection(
        id: 'D05',
        class: 'yii\base\InvalidParamException',
        member: '',
        contexts: [
            Context::ClassConstant,
            Context::StaticAccess,
            Context::ClassString,
            Context::Import,
            Context::ClassItem,
        ],
        release: '2.0.14',
        change: Change::RemovedClass,
        message: 'deprecated since Yii 2.0.14 in favor of yii\base\InvalidArgumentException and removed in Yii 22.0.',
        tip: 'Name yii\base\InvalidArgumentException instead, or remove the reference.',
    ),
    new Detection(
        id: 'V2014-03',
        class: 'yii\db\Expression',
        member: '',
        contexts: [Context::Instanceof, Context::Type],
        release: '2.0.14',
        change: Change::ChangedBehavior,
        message: 'since Yii 2.0.14, other expression kinds, such as ArrayExpression, JsonExpression, PdoValue, Query '
            . 'and conditions, implement yii\db\ExpressionInterface without extending Expression.',
        tip: 'Check yii\db\ExpressionInterface where any expression kind is acceptable.',
    ),
];

foreach (['yii\caching\XCache', 'yii\caching\ZendDataCache'] as $class) {
    $detections[] = new Detection(
        id: 'V2054-02, C03, C04',
        class: $class,
        member: '',
        contexts: $allClassContexts,
        release: '2.0.14',
        change: Change::RemovedClass,
        message: 'deprecated since Yii 2.0.14 and removed in Yii 2.0.54.',
        tip: 'Configure another cache component, such as yii\caching\FileCache or an APCu, Redis or Memcached cache.',
    );
}

$detections = [
    ...$detections,
    new Detection(
        id: 'V2050-C01',
        class: 'yii\base\Object',
        member: '',
        contexts: [Context::Extends],
        release: '2.0.50',
        change: Change::RemovedClass,
        message: 'deprecated since Yii 2.0.13 in favor of yii\base\BaseObject and removed in Yii 2.0.50.',
        tip: 'Extend yii\base\BaseObject instead.',
        set: 'YII_2_0_50',
    ),
    new Detection(
        id: 'V2050-C01',
        class: 'yii\base\Object',
        member: '',
        contexts: [
            Context::New,
            Context::Instanceof,
            Context::Type,
            Context::ClassConstant,
            Context::StaticAccess,
            Context::ClassString,
            Context::Import,
            Context::ClassItem,
        ],
        release: '2.0.50',
        change: Change::RemovedClass,
        message: 'deprecated since Yii 2.0.13 in favor of yii\base\BaseObject and removed in Yii 2.0.50.',
        tip: 'Name yii\base\BaseObject instead; it matches every BaseObject subclass, not only former Object ones.',
    ),
    new Detection(
        id: 'C01, C02',
        class: 'yii\caching\ApcCache',
        member: '',
        contexts: [Context::New, Context::ClassItem],
        release: '22.0',
        change: Change::RemovedClass,
        message: 'removed in Yii 22.0 and replaced by yii\caching\ApcuCache.',
        tip: 'Legacy APC (useApcu false or unset) has no Yii 22.0 replacement; configure an APCu or another cache.',
        set: 'YII_22',
        setConditions: [new OtherOption('useApcu', [true], true)],
    ),
    new Detection(
        id: 'C01',
        class: 'yii\caching\ApcCache',
        member: '',
        contexts: [
            Context::Extends,
            Context::Instanceof,
            Context::Catch,
            Context::Type,
            Context::ClassConstant,
            Context::StaticAccess,
            Context::ClassString,
            Context::Import,
        ],
        release: '22.0',
        change: Change::RemovedClass,
        message: 'removed in Yii 22.0 and replaced by yii\caching\ApcuCache.',
        tip: 'Name yii\caching\ApcuCache once the application requires Yii 22.0.',
    ),
];

foreach (
    [
        'yii\db\cubrid\Schema',
        'yii\db\cubrid\QueryBuilder',
        'yii\db\cubrid\ColumnSchemaBuilder',
        'yii\db\cubrid\conditions\LikeConditionBuilder',
    ] as $class
) {
    $detections[] = new Detection(
        id: 'R08',
        class: $class,
        member: '',
        contexts: $allClassContexts,
        release: '22.0',
        change: Change::RemovedClass,
        message: 'removed in Yii 22.0 with the CUBRID support.',
        tip: 'Move the database to a supported DBMS; Yii 22.0 has no CUBRID driver.',
    );
}

// Texts.
return [
    ...$detections,
    new Detection(
        id: 'D37, V2014-B10',
        class: '',
        member: '~^@yii/views/createJunctionMigration\.php$~',
        contexts: [Context::Text],
        release: '2.0.14',
        change: Change::RemovedPath,
        message: 'view deprecated since Yii 2.0.8 and removed in Yii 22.0.',
        tip: "Use '@yii/views/createTableMigration.php', the default template of create_junction.",
        set: 'YII_2_0_14',
        setConditions: [new ArrayKey('create_junction')],
    ),
    new Detection(
        id: 'F01, F03',
        class: '',
        member: '~^@bower/~',
        contexts: [Context::Text],
        release: '22.0',
        change: Change::RemovedPath,
        message: 'Yii 22.0 no longer registers the @bower alias.',
        tip: 'On Yii 22.0, install the package with NPM and use @npm/...; before Yii 22.0, @npm points at the Asset '
            . 'Packagist layout, so keep @bower until the switch.',
    ),
    new Detection(
        id: 'R08',
        class: '',
        member: '~^cubrid:~i',
        contexts: [Context::Text],
        release: '22.0',
        change: Change::RemovedPath,
        message: 'CUBRID DSN; Yii 22.0 removes the CUBRID support.',
        tip: 'Move the database to a supported DBMS; Yii 22.0 has no CUBRID driver.',
        conditions: [new ArrayKey('dsn')],
    ),
    new Detection(
        id: 'A04',
        class: '',
        member: '~(?:\{YII2_PATH\}|/yiisoft/yii2)/classes\.php$~',
        contexts: [Context::Include],
        release: '22.0',
        change: Change::RemovedPath,
        message: 'Yii 22.0 removes framework/classes.php; Composer is the only class autoloader.',
        tip: 'Remove the include; Composer\'s vendor/autoload.php loads the framework classes.',
    ),
];
