<?php

declare(strict_types=1);

use PhpParser\Node\Expr\Cast\Bool_;
use PhpParser\Node\Expr\Cast\Double;
use PhpParser\Node\Expr\Cast\Int_;
use PhpParser\Node\Expr\Cast\String_;
use Rector\Arguments\Rector\ClassMethod\ArgumentAdderRector;
use Rector\Arguments\ValueObject\ArgumentAdder;
use Rector\CodeQuality\Rector\ClassMethod\OptionalParametersAfterRequiredRector;
use Rector\CodingStyle\Rector\ArrowFunction\ArrowFunctionDelegatingCallToFirstClassCallableRector;
use Rector\CodingStyle\Rector\Closure\ClosureDelegatingCallToFirstClassCallableRector;
use Rector\CodingStyle\Rector\FuncCall\ClosureFromCallableToFirstClassCallableRector;
use Rector\CodingStyle\Rector\FuncCall\ConsistentImplodeRector;
use Rector\CodingStyle\Rector\FuncCall\FunctionFirstClassCallableRector;
use Rector\DeadCode\Rector\StaticCall\RemoveParentCallWithoutParentRector;
use Rector\Php52\Rector\Property\VarToPublicPropertyRector;
use Rector\Php52\Rector\Switch_\ContinueToBreakInSwitchRector;
use Rector\Php53\Rector\FuncCall\DirNameFileConstantToDirConstantRector;
use Rector\Php53\Rector\Ternary\TernaryToElvisRector;
use Rector\Php53\Rector\Variable\ReplaceHttpServerVarsByServerRector;
use Rector\Php54\Rector\Array_\LongArrayToShortArrayRector;
use Rector\Php54\Rector\Break_\RemoveZeroBreakContinueRector;
use Rector\Php54\Rector\FuncCall\RemoveReferenceFromCallRector;
use Rector\Php55\Rector\Class_\ClassConstantToSelfClassRector;
use Rector\Php55\Rector\ClassConstFetch\StaticToSelfOnFinalClassRector;
use Rector\Php55\Rector\FuncCall\GetCalledClassToSelfClassRector;
use Rector\Php55\Rector\FuncCall\GetCalledClassToStaticClassRector;
use Rector\Php55\Rector\FuncCall\PregReplaceEModifierRector;
use Rector\Php55\Rector\String_\StringClassNameToClassConstantRector;
use Rector\Php56\Rector\FuncCall\PowToExpRector;
use Rector\Php70\Rector\Assign\ListSplitStringRector;
use Rector\Php70\Rector\Break_\BreakNotInLoopOrSwitchToReturnRector;
use Rector\Php70\Rector\ClassMethod\Php4ConstructorRector;
use Rector\Php70\Rector\FuncCall\CallUserMethodRector;
use Rector\Php70\Rector\FuncCall\EregToPregMatchRector;
use Rector\Php70\Rector\FuncCall\MultiDirnameRector;
use Rector\Php70\Rector\FuncCall\RandomFunctionRector;
use Rector\Php70\Rector\FuncCall\RenameMktimeWithoutArgsToTimeRector;
use Rector\Php70\Rector\FunctionLike\ExceptionHandlerTypehintRector;
use Rector\Php70\Rector\If_\IfToSpaceshipRector;
use Rector\Php70\Rector\List_\EmptyListRector;
use Rector\Php70\Rector\MethodCall\ThisCallOnStaticMethodToStaticCallRector;
use Rector\Php70\Rector\StmtsAwareInterface\IfIssetToCoalescingRector;
use Rector\Php70\Rector\Switch_\ReduceMultipleDefaultSwitchRector;
use Rector\Php70\Rector\Ternary\TernaryToNullCoalescingRector;
use Rector\Php70\Rector\Ternary\TernaryToSpaceshipRector;
use Rector\Php70\Rector\Variable\WrapVariableVariableNameInCurlyBracesRector;
use Rector\Php71\Rector\Assign\AssignArrayToStringRector;
use Rector\Php71\Rector\BinaryOp\BinaryOpBetweenNumberAndStringRector;
use Rector\Php71\Rector\BooleanOr\IsIterableRector;
use Rector\Php71\Rector\FuncCall\RemoveExtraParametersRector;
use Rector\Php71\Rector\List_\ListToArrayDestructRector;
use Rector\Php71\Rector\TryCatch\MultiExceptionCatchRector;
use Rector\Php72\Rector\Assign\ListEachRector;
use Rector\Php72\Rector\Assign\ReplaceEachAssignmentWithKeyCurrentRector;
use Rector\Php72\Rector\FuncCall\CreateFunctionToAnonymousFunctionRector;
use Rector\Php72\Rector\FuncCall\GetClassOnNullRector;
use Rector\Php72\Rector\FuncCall\ParseStrWithResultArgumentRector;
use Rector\Php72\Rector\FuncCall\StringifyDefineRector;
use Rector\Php72\Rector\FuncCall\StringsAssertNakedRector;
use Rector\Php72\Rector\Unset_\UnsetCastRector;
use Rector\Php72\Rector\While_\WhileEachToForeachRector;
use Rector\Php73\Rector\BooleanOr\IsCountableRector;
use Rector\Php73\Rector\ConstFetch\SensitiveConstantNameRector;
use Rector\Php73\Rector\FuncCall\ArrayKeyFirstLastRector;
use Rector\Php73\Rector\FuncCall\ArrayKeysToArrayKeyFirstLastRector;
use Rector\Php73\Rector\FuncCall\RegexDashEscapeRector;
use Rector\Php73\Rector\FuncCall\SensitiveDefineRector;
use Rector\Php73\Rector\FuncCall\SetCookieRector;
use Rector\Php73\Rector\FuncCall\StringifyStrNeedlesRector;
use Rector\Php74\Rector\ArrayDimFetch\CurlyToSquareBracketArrayStringRector;
use Rector\Php74\Rector\Assign\NullCoalescingOperatorRector;
use Rector\Php74\Rector\FuncCall\ArrayKeyExistsOnPropertyRector;
use Rector\Php74\Rector\FuncCall\FilterVarToAddSlashesRector;
use Rector\Php74\Rector\FuncCall\HebrevcToNl2brHebrevRector;
use Rector\Php74\Rector\FuncCall\MbStrrposEncodingArgumentPositionRector;
use Rector\Php74\Rector\FuncCall\MoneyFormatToNumberFormatRector;
use Rector\Php74\Rector\FuncCall\RestoreIncludePathToIniRestoreRector;
use Rector\Php74\Rector\If_\IfToNullCoalescingAssignRector;
use Rector\Php74\Rector\Property\RestoreDefaultNullToNullableTypePropertyRector;
use Rector\Php74\Rector\StaticCall\ExportToReflectionFunctionRector;
use Rector\Php74\Rector\Ternary\ParenthesizeNestedTernaryRector;
use Rector\Php80\Rector\Catch_\RemoveUnusedVariableInCatchRector;
use Rector\Php80\Rector\Class_\ClassPropertyAssignToConstructorPromotionRector;
use Rector\Php80\Rector\Class_\StringableForToStringRector;
use Rector\Php80\Rector\ClassConstFetch\ClassOnThisVariableObjectRector;
use Rector\Php80\Rector\ClassMethod\AddParamBasedOnParentClassMethodRector;
use Rector\Php80\Rector\ClassMethod\FinalPrivateToPrivateVisibilityRector;
use Rector\Php80\Rector\ClassMethod\SetStateToStaticRector;
use Rector\Php80\Rector\FuncCall\ClassOnObjectRector;
use Rector\Php80\Rector\FuncCall\GetHeadersArgumentFormatRector;
use Rector\Php80\Rector\FuncCall\VersionCompareFuncCallArgumentRector;
use Rector\Php80\Rector\Identical\StrEndsWithRector;
use Rector\Php80\Rector\Identical\StrStartsWithRector;
use Rector\Php80\Rector\NotIdentical\MbStrContainsRector;
use Rector\Php80\Rector\NotIdentical\StrContainsRector;
use Rector\Php80\Rector\Switch_\ChangeSwitchToMatchRector;
use Rector\Php80\Rector\Ternary\GetDebugTypeRector;
use Rector\Php80\Rector\Ternary\TernaryToNullsafeCoalesceRector;
use Rector\Php81\Rector\Array_\ArrayToFirstClassCallableRector;
use Rector\Php81\Rector\Class_\MyCLabsClassToEnumRector;
use Rector\Php81\Rector\Class_\SpatieEnumClassToEnumRector;
use Rector\Php81\Rector\FuncCall\NullToStrictIntPregSlitFuncCallLimitArgRector;
use Rector\Php81\Rector\MethodCall\MyCLabsMethodCallToEnumConstRector;
use Rector\Php81\Rector\MethodCall\RemoveReflectionSetAccessibleCallsRector;
use Rector\Php81\Rector\MethodCall\SpatieEnumMethodCallToEnumConstRector;
use Rector\Php81\Rector\New_\MyCLabsConstructorCallToEnumFromRector;
use Rector\Php81\Rector\Property\ReadOnlyPropertyRector;
use Rector\Php82\Rector\Class_\ReadOnlyClassRector;
use Rector\Php82\Rector\Encapsed\VariableInStringInterpolationFixerRector;
use Rector\Php82\Rector\FuncCall\Utf8DecodeEncodeToMbConvertEncodingRector;
use Rector\Php82\Rector\New_\FilesystemIteratorSkipDotsRector;
use Rector\Php83\Rector\BooleanAnd\JsonValidateRector;
use Rector\Php83\Rector\Class_\ReadOnlyAnonymousClassRector;
use Rector\Php83\Rector\ClassConst\AddTypeToConstRector;
use Rector\Php83\Rector\FuncCall\CombineHostPortLdapUriRector;
use Rector\Php83\Rector\FuncCall\DynamicClassConstFetchRector;
use Rector\Php83\Rector\FuncCall\RemoveGetClassGetParentClassNoArgsRector;
use Rector\Php84\Rector\Foreach_\ForeachToArrayAllRector;
use Rector\Php84\Rector\Foreach_\ForeachToArrayAnyRector;
use Rector\Php84\Rector\Foreach_\ForeachToArrayFindKeyRector;
use Rector\Php84\Rector\Foreach_\ForeachToArrayFindRector;
use Rector\Php84\Rector\FuncCall\AddEscapeArgumentRector;
use Rector\Php84\Rector\FuncCall\RoundingModeEnumRector;
use Rector\Php84\Rector\Param\ExplicitNullableParamTypeRector;
use Rector\Php85\Rector\ArrayDimFetch\ArrayFirstLastRector;
use Rector\Php85\Rector\Class_\SleepToSerializeRector;
use Rector\Php85\Rector\Class_\WakeupToUnserializeRector;
use Rector\Php85\Rector\ClassMethod\NullDebugInfoReturnRector;
use Rector\Php85\Rector\FuncCall\ArrayKeyExistsNullToEmptyStringRector;
use Rector\Php85\Rector\FuncCall\ChrArgModuloRector;
use Rector\Php85\Rector\FuncCall\OrdSingleByteRector;
use Rector\Php85\Rector\FuncCall\RemoveFinfoBufferContextArgRector;
use Rector\Php85\Rector\Property\AddOverrideAttributeToOverriddenPropertiesRector;
use Rector\Php85\Rector\ShellExec\ShellExecFunctionCallOverBackticksRector;
use Rector\Php85\Rector\Switch_\ColonAfterSwitchCaseRector;
use Rector\Php86\Rector\Class_\ConstructorReadonlyAssignToDefaultRector;
use Rector\Php86\Rector\FuncCall\MinMaxToClampRector;
use Rector\Removing\Rector\FuncCall\RemoveFuncCallArgRector;
use Rector\Removing\Rector\FuncCall\RemoveFuncCallRector;
use Rector\Removing\ValueObject\RemoveFuncCallArg;
use Rector\Renaming\Rector\Cast\RenameCastRector;
use Rector\Renaming\Rector\ClassConstFetch\RenameClassConstFetchRector;
use Rector\Renaming\Rector\ConstFetch\RenameConstantRector;
use Rector\Renaming\Rector\FuncCall\RenameFunctionRector;
use Rector\Renaming\Rector\MethodCall\RenameMethodRector;
use Rector\Renaming\ValueObject\MethodCallRename;
use Rector\Renaming\ValueObject\RenameCast;
use Rector\Renaming\ValueObject\RenameClassAndConstFetch;
use Rector\Transform\Rector\StaticCall\StaticCallToFuncCallRector;
use Rector\Transform\ValueObject\StaticCallToFuncCall;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnNeverTypeRector;
use Rector\ValueObject\PhpVersion;
use Rector\Visibility\Rector\ClassMethod\ExplicitPublicClassMethodRector;

/*
 * `Pdo\Mysql` and the other PDO driver classes exist only from PHP 8.4, above the package floor, so their names are
 * built from the driver name instead of being written as class-name strings that tools would turn into `::class`.
 */
$pdoDriverConstant = static fn(string $driver, string $constant, string $newConstant): RenameClassAndConstFetch
    => new RenameClassAndConstFetch('PDO', $constant, 'Pdo\\' . $driver, $newConstant);

/**
 * Classifies every rule of Rector's PHP upgrade sets for `yii\leap\LeapSetList::PHP` (`config/sets/php.php`).
 *
 * - `rules`: every rule class that Rector's version-based PHP set or its polyfill set registers, in Rector's
 *   registration order. The set registers each one except those listed in `excluded`; Rector applies a registered rule
 *   only when the PHP version of the analyzed project reaches the rule's minimum version.
 * - `constrained`: rules that the set registers together with the configuration-level constraint it applies.
 * - `excluded`: rules that the set never registers, because they change what Yii code does or no set option can limit
 *   them to the code they handle correctly.
 * - `configured`: the configured rules of Rector's version-based PHP set, copied with the PHP version each one is bound
 *   to; the set registers each one only when the PHP version of the analyzed project reaches that version.
 * - `excludedConfigured`: configured rules that the set never registers.
 * - `excludedEntries`: single entries of the configured rules above that the set never registers, as Rector's
 *   version-based PHP set lists them, with the PHP version they are bound to.
 *
 * `tests/PhpRuleClassificationTest.php` compares this file with the installed Rector, so a Rector release that adds,
 * removes or changes a PHP rule fails the tests instead of changing the set unreviewed.
 */
return [
    'rules' => [
        // PHP 5.2
        VarToPublicPropertyRector::class,
        ContinueToBreakInSwitchRector::class,
        // PHP 5.3
        ExplicitPublicClassMethodRector::class,
        TernaryToElvisRector::class,
        DirNameFileConstantToDirConstantRector::class,
        ReplaceHttpServerVarsByServerRector::class,
        // PHP 5.4
        LongArrayToShortArrayRector::class,
        RemoveReferenceFromCallRector::class,
        RemoveZeroBreakContinueRector::class,
        // PHP 5.5
        StringClassNameToClassConstantRector::class,
        ClassConstantToSelfClassRector::class,
        PregReplaceEModifierRector::class,
        GetCalledClassToSelfClassRector::class,
        GetCalledClassToStaticClassRector::class,
        StaticToSelfOnFinalClassRector::class,
        // PHP 5.6
        PowToExpRector::class,
        // PHP 7.0
        Php4ConstructorRector::class,
        TernaryToNullCoalescingRector::class,
        RandomFunctionRector::class,
        ExceptionHandlerTypehintRector::class,
        MultiDirnameRector::class,
        ListSplitStringRector::class,
        EmptyListRector::class,
        CallUserMethodRector::class,
        EregToPregMatchRector::class,
        ReduceMultipleDefaultSwitchRector::class,
        TernaryToSpaceshipRector::class,
        WrapVariableVariableNameInCurlyBracesRector::class,
        IfToSpaceshipRector::class,
        ThisCallOnStaticMethodToStaticCallRector::class,
        BreakNotInLoopOrSwitchToReturnRector::class,
        RenameMktimeWithoutArgsToTimeRector::class,
        IfIssetToCoalescingRector::class,
        // PHP 7.1
        IsIterableRector::class,
        MultiExceptionCatchRector::class,
        AssignArrayToStringRector::class,
        RemoveExtraParametersRector::class,
        BinaryOpBetweenNumberAndStringRector::class,
        ListToArrayDestructRector::class,
        // PHP 7.2
        GetClassOnNullRector::class,
        ParseStrWithResultArgumentRector::class,
        StringsAssertNakedRector::class,
        CreateFunctionToAnonymousFunctionRector::class,
        StringifyDefineRector::class,
        WhileEachToForeachRector::class,
        ListEachRector::class,
        ReplaceEachAssignmentWithKeyCurrentRector::class,
        UnsetCastRector::class,
        // PHP 7.3
        StringifyStrNeedlesRector::class,
        RegexDashEscapeRector::class,
        SetCookieRector::class,
        IsCountableRector::class,
        ArrayKeyFirstLastRector::class,
        ArrayKeysToArrayKeyFirstLastRector::class,
        SensitiveDefineRector::class,
        SensitiveConstantNameRector::class,
        // PHP 7.4
        ArrayKeyExistsOnPropertyRector::class,
        FilterVarToAddSlashesRector::class,
        ExportToReflectionFunctionRector::class,
        MbStrrposEncodingArgumentPositionRector::class,
        NullCoalescingOperatorRector::class,
        IfToNullCoalescingAssignRector::class,
        RestoreDefaultNullToNullableTypePropertyRector::class,
        CurlyToSquareBracketArrayStringRector::class,
        MoneyFormatToNumberFormatRector::class,
        ParenthesizeNestedTernaryRector::class,
        RestoreIncludePathToIniRestoreRector::class,
        HebrevcToNl2brHebrevRector::class,
        // PHP 8.0
        StrContainsRector::class,
        StrStartsWithRector::class,
        StrEndsWithRector::class,
        StringableForToStringRector::class,
        ClassOnObjectRector::class,
        GetDebugTypeRector::class,
        TernaryToNullsafeCoalesceRector::class,
        RemoveUnusedVariableInCatchRector::class,
        ClassPropertyAssignToConstructorPromotionRector::class,
        ChangeSwitchToMatchRector::class,
        RemoveParentCallWithoutParentRector::class,
        SetStateToStaticRector::class,
        FinalPrivateToPrivateVisibilityRector::class,
        AddParamBasedOnParentClassMethodRector::class,
        ClassOnThisVariableObjectRector::class,
        ConsistentImplodeRector::class,
        OptionalParametersAfterRequiredRector::class,
        VersionCompareFuncCallArgumentRector::class,
        GetHeadersArgumentFormatRector::class,
        // PHP 8.1
        ReturnNeverTypeRector::class,
        MyCLabsClassToEnumRector::class,
        MyCLabsMethodCallToEnumConstRector::class,
        MyCLabsConstructorCallToEnumFromRector::class,
        ReadOnlyPropertyRector::class,
        SpatieEnumClassToEnumRector::class,
        SpatieEnumMethodCallToEnumConstRector::class,
        NullToStrictIntPregSlitFuncCallLimitArgRector::class,
        ArrayToFirstClassCallableRector::class,
        ArrowFunctionDelegatingCallToFirstClassCallableRector::class,
        ClosureDelegatingCallToFirstClassCallableRector::class,
        ClosureFromCallableToFirstClassCallableRector::class,
        FunctionFirstClassCallableRector::class,
        RemoveReflectionSetAccessibleCallsRector::class,
        // PHP 8.2
        ReadOnlyClassRector::class,
        Utf8DecodeEncodeToMbConvertEncodingRector::class,
        FilesystemIteratorSkipDotsRector::class,
        VariableInStringInterpolationFixerRector::class,
        // PHP 8.3
        AddTypeToConstRector::class,
        CombineHostPortLdapUriRector::class,
        RemoveGetClassGetParentClassNoArgsRector::class,
        ReadOnlyAnonymousClassRector::class,
        DynamicClassConstFetchRector::class,
        JsonValidateRector::class,
        // PHP 8.4
        ExplicitNullableParamTypeRector::class,
        RoundingModeEnumRector::class,
        AddEscapeArgumentRector::class,
        ForeachToArrayFindRector::class,
        ForeachToArrayFindKeyRector::class,
        ForeachToArrayAllRector::class,
        ForeachToArrayAnyRector::class,
        // PHP 8.5
        ArrayFirstLastRector::class,
        RemoveFinfoBufferContextArgRector::class,
        NullDebugInfoReturnRector::class,
        ColonAfterSwitchCaseRector::class,
        ArrayKeyExistsNullToEmptyStringRector::class,
        ChrArgModuloRector::class,
        SleepToSerializeRector::class,
        OrdSingleByteRector::class,
        WakeupToUnserializeRector::class,
        ShellExecFunctionCallOverBackticksRector::class,
        AddOverrideAttributeToOverriddenPropertiesRector::class,
        // PHP 8.6
        MinMaxToClampRector::class,
        ConstructorReadonlyAssignToDefaultRector::class,
        // PHP 8.0, registered only by Rector's polyfill set
        MbStrContainsRector::class,
    ],
    'constrained' => [
        ReturnNeverTypeRector::class
            => 'Type-guarded by yii\base\BaseObject: no never on the methods of non-final Yii classes.',
    ],
    'excluded' => [
        RemoveExtraParametersRector::class
            => 'Drops call arguments that an override of the called method still reads.',
        GetClassOnNullRector::class
            => 'Evaluates the operand twice and returns the enclosing class name for null instead of failing.',
        MbStrContainsRector::class
            => 'Keeps the mb_strpos() encoding argument, so str_contains() gets three and throws ArgumentCountError.',
        GetDebugTypeRector::class
            => 'Renames scalar type names (integer to int, NULL to null), which breaks code that compares them.',
        ClassPropertyAssignToConstructorPromotionRector::class
            => 'Renames parameters Yii::createObject() passes by name; moves assignments before parent::__construct().',
        ChangeSwitchToMatchRector::class
            => 'match compares strictly: a switch with true or false cases on a loose value takes another branch.',
        ArrayToFirstClassCallableRector::class
            => 'Component::off() compares handlers by identity and cannot detach a handler stored as a new closure.',
        ArrowFunctionDelegatingCallToFirstClassCallableRector::class
            => 'The function gets the extra arguments Yii passes to callbacks, such as the four of DataColumn::$value.',
        ClosureDelegatingCallToFirstClassCallableRector::class
            => 'Yii passes extra arguments to configured callbacks (four to DataColumn::$value); internal ones throw.',
        SleepToSerializeRector::class
            => 'Needs a guard for subclasses of yii\db\Connection and BatchQueryResult that no set option offers.',
        OrdSingleByteRector::class
            => 'ord($s) becomes ord($s[0]): an empty string then raises a warning that Yii turns into ErrorException.',
        WakeupToUnserializeRector::class
            => 'The generated __unserialize() drops protected and private state, whose serialized keys are mangled.',
    ],
    'configured' => [
        [
            RemoveFuncCallArgRector::class,
            PhpVersion::PHP_52,
            [
                new RemoveFuncCallArg('ldap_first_attribute', 2),
            ],
        ],
        [
            RenameFunctionRector::class,
            PhpVersion::PHP_54,
            [
                'mysqli_param_count' => 'mysqli_stmt_param_count',
            ],
        ],
        [
            RenameFunctionRector::class,
            PhpVersion::PHP_56,
            [
                'mcrypt_generic_end' => 'mcrypt_generic_deinit',
                'set_socket_blocking' => 'stream_set_blocking',
                'ocibindbyname' => 'oci_bind_by_name',
                'ocicancel' => 'oci_cancel',
                'ocicolumnisnull' => 'oci_field_is_null',
                'ocicolumnname' => 'oci_field_name',
                'ocicolumnprecision' => 'oci_field_precision',
                'ocicolumnscale' => 'oci_field_scale',
                'ocicolumnsize' => 'oci_field_size',
                'ocicolumntype' => 'oci_field_type',
                'ocicolumntyperaw' => 'oci_field_type_raw',
                'ocicommit' => 'oci_commit',
                'ocidefinebyname' => 'oci_define_by_name',
                'ocierror' => 'oci_error',
                'ociexecute' => 'oci_execute',
                'ocifetch' => 'oci_fetch',
                'ocifetchstatement' => 'oci_fetch_all',
                'ocifreecursor' => 'oci_free_statement',
                'ocifreestatement' => 'oci_free_statement',
                'ociinternaldebug' => 'oci_internal_debug',
                'ocilogoff' => 'oci_close',
                'ocilogon' => 'oci_connect',
                'ocinewcollection' => 'oci_new_collection',
                'ocinewcursor' => 'oci_new_cursor',
                'ocinewdescriptor' => 'oci_new_descriptor',
                'ocinlogon' => 'oci_new_connect',
                'ocinumcols' => 'oci_num_fields',
                'ociparse' => 'oci_parse',
                'ociplogon' => 'oci_pconnect',
                'ociresult' => 'oci_result',
                'ocirollback' => 'oci_rollback',
                'ocirowcount' => 'oci_num_rows',
                'ociserverversion' => 'oci_server_version',
                'ocisetprefetch' => 'oci_set_prefetch',
                'ocistatementtype' => 'oci_statement_type',
            ],
        ],
        [
            RenameFunctionRector::class,
            PhpVersion::PHP_72,
            [
                'gmp_random' => 'gmp_random_bits',
                'read_exif_data' => 'exif_read_data',
            ],
        ],
        [
            RenameFunctionRector::class,
            PhpVersion::PHP_73,
            [
                'image2wbmp' => 'imagewbmp',
                'mbregex_encoding' => 'mb_regex_encoding',
                'mbereg' => 'mb_ereg',
                'mberegi' => 'mb_eregi',
                'mbereg_replace' => 'mb_ereg_replace',
                'mberegi_replace' => 'mb_eregi_replace',
                'mbsplit' => 'mb_split',
                'mbereg_match' => 'mb_ereg_match',
                'mbereg_search' => 'mb_ereg_search',
                'mbereg_search_pos' => 'mb_ereg_search_pos',
                'mbereg_search_regs' => 'mb_ereg_search_regs',
                'mbereg_search_init' => 'mb_ereg_search_init',
                'mbereg_search_getregs' => 'mb_ereg_search_getregs',
                'mbereg_search_getpos' => 'mb_ereg_search_getpos',
            ],
        ],
        [
            RenameFunctionRector::class,
            PhpVersion::PHP_74,
            [
                'is_real' => 'is_float',
            ],
        ],
        [
            RenameCastRector::class,
            PhpVersion::PHP_74,
            [
                new RenameCast(Double::class, Double::KIND_REAL, Double::KIND_FLOAT),
            ],
        ],
        [
            StaticCallToFuncCallRector::class,
            PhpVersion::PHP_80,
            [
                new StaticCallToFuncCall('Nette\Utils\Strings', 'startsWith', 'str_starts_with'),
                new StaticCallToFuncCall('Nette\Utils\Strings', 'endsWith', 'str_ends_with'),
                new StaticCallToFuncCall('Nette\Utils\Strings', 'contains', 'str_contains'),
            ],
        ],
        [
            ArgumentAdderRector::class,
            PhpVersion::PHP_80,
            [
                new ArgumentAdder('Nette\Utils\Strings', 'replace', 2, 'replacement', ''),
            ],
        ],
        [
            RenameFunctionRector::class,
            PhpVersion::PHP_80,
            [
                'pg_clientencoding' => 'pg_client_encoding',
                'pg_cmdtuples' => 'pg_affected_rows',
                'pg_errormessage' => 'pg_last_error',
                'pg_fieldisnull' => 'pg_field_is_null',
                'pg_fieldname' => 'pg_field_name',
                'pg_fieldnum' => 'pg_field_num',
                'pg_fieldprtlen' => 'pg_field_prtlen',
                'pg_fieldsize' => 'pg_field_size',
                'pg_fieldtype' => 'pg_field_type',
                'pg_freeresult' => 'pg_free_result',
                'pg_getlastoid' => 'pg_last_oid',
                'pg_loclose' => 'pg_lo_close',
                'pg_locreate' => 'pg_lo_create',
                'pg_loexport' => 'pg_lo_export',
                'pg_loimport' => 'pg_lo_import',
                'pg_loopen' => 'pg_lo_open',
                'pg_loread' => 'pg_lo_read',
                'pg_loreadall' => 'pg_lo_read_all',
                'pg_lounlink' => 'pg_lo_unlink',
                'pg_lowrite' => 'pg_lo_write',
                'pg_numfields' => 'pg_num_fields',
                'pg_numrows' => 'pg_num_rows',
                'pg_result' => 'pg_fetch_result',
                'pg_setclientencoding' => 'pg_set_client_encoding',
            ],
        ],
        [
            RemoveFuncCallArgRector::class,
            PhpVersion::PHP_85,
            [
                new RemoveFuncCallArg('openssl_pkey_derive', 2),
                new RemoveFuncCallArg('get_defined_functions', 0),
            ],
        ],
        [
            RenameMethodRector::class,
            PhpVersion::PHP_85,
            [
                new MethodCallRename('SplObjectStorage', 'contains', 'offsetExists'),
                new MethodCallRename('SplObjectStorage', 'attach', 'offsetSet'),
                new MethodCallRename('SplObjectStorage', 'detach', 'offsetUnset'),
            ],
        ],
        [
            RenameFunctionRector::class,
            PhpVersion::PHP_85,
            [
                'socket_set_timeout' => 'stream_set_timeout',
                'mysqli_execute' => 'mysqli_stmt_execute',
            ],
        ],
        [
            RenameClassConstFetchRector::class,
            PhpVersion::PHP_85,
            [
                $pdoDriverConstant('Dblib', 'DBLIB_ATTR_CONNECTION_TIMEOUT', 'ATTR_CONNECTION_TIMEOUT'),
                $pdoDriverConstant('Dblib', 'DBLIB_ATTR_QUERY_TIMEOUT', 'ATTR_QUERY_TIMEOUT'),
                $pdoDriverConstant('Dblib', 'DBLIB_ATTR_STRINGIFY_UNIQUEIDENTIFIER', 'ATTR_STRINGIFY_UNIQUEIDENTIFIER'),
                $pdoDriverConstant('Dblib', 'DBLIB_ATTR_VERSION', 'ATTR_VERSION'),
                $pdoDriverConstant('Dblib', 'DBLIB_ATTR_TDS_VERSION', 'ATTR_TDS_VERSION'),
                $pdoDriverConstant('Dblib', 'DBLIB_ATTR_SKIP_EMPTY_ROWSETS', 'ATTR_SKIP_EMPTY_ROWSETS'),
                $pdoDriverConstant('Dblib', 'DBLIB_ATTR_DATETIME_CONVERT', 'ATTR_DATETIME_CONVERT'),
                $pdoDriverConstant('Firebird', 'FB_ATTR_DATE_FORMAT', 'ATTR_DATE_FORMAT'),
                $pdoDriverConstant('Firebird', 'FB_ATTR_TIME_FORMAT', 'ATTR_TIME_FORMAT'),
                $pdoDriverConstant('Firebird', 'FB_ATTR_TIMESTAMP_FORMAT', 'ATTR_TIMESTAMP_FORMAT'),
                $pdoDriverConstant('Mysql', 'MYSQL_ATTR_USE_BUFFERED_QUERY', 'ATTR_USE_BUFFERED_QUERY'),
                $pdoDriverConstant('Mysql', 'MYSQL_ATTR_LOCAL_INFILE', 'ATTR_LOCAL_INFILE'),
                $pdoDriverConstant('Mysql', 'MYSQL_ATTR_LOCAL_INFILE_DIRECTORY', 'ATTR_LOCAL_INFILE_DIRECTORY'),
                $pdoDriverConstant('Mysql', 'MYSQL_ATTR_INIT_COMMAND', 'ATTR_INIT_COMMAND'),
                $pdoDriverConstant('Mysql', 'MYSQL_ATTR_MAX_BUFFER_SIZE', 'ATTR_MAX_BUFFER_SIZE'),
                $pdoDriverConstant('Mysql', 'MYSQL_ATTR_READ_DEFAULT_FILE', 'ATTR_READ_DEFAULT_FILE'),
                $pdoDriverConstant('Mysql', 'MYSQL_ATTR_READ_DEFAULT_GROUP', 'ATTR_READ_DEFAULT_GROUP'),
                $pdoDriverConstant('Mysql', 'MYSQL_ATTR_COMPRESS', 'ATTR_COMPRESS'),
                $pdoDriverConstant('Mysql', 'MYSQL_ATTR_DIRECT_QUERY', 'ATTR_DIRECT_QUERY'),
                $pdoDriverConstant('Mysql', 'MYSQL_ATTR_FOUND_ROWS', 'ATTR_FOUND_ROWS'),
                $pdoDriverConstant('Mysql', 'MYSQL_ATTR_IGNORE_SPACE', 'ATTR_IGNORE_SPACE'),
                $pdoDriverConstant('Mysql', 'MYSQL_ATTR_SSL_KEY', 'ATTR_SSL_KEY'),
                $pdoDriverConstant('Mysql', 'MYSQL_ATTR_SSL_CERT', 'ATTR_SSL_CERT'),
                $pdoDriverConstant('Mysql', 'MYSQL_ATTR_SSL_CA', 'ATTR_SSL_CA'),
                $pdoDriverConstant('Mysql', 'MYSQL_ATTR_SSL_CAPATH', 'ATTR_SSL_CAPATH'),
                $pdoDriverConstant('Mysql', 'MYSQL_ATTR_SSL_CIPHER', 'ATTR_SSL_CIPHER'),
                $pdoDriverConstant('Mysql', 'MYSQL_ATTR_SSL_VERIFY_SERVER_CERT', 'ATTR_SSL_VERIFY_SERVER_CERT'),
                $pdoDriverConstant('Mysql', 'MYSQL_ATTR_SERVER_PUBLIC_KEY', 'ATTR_SERVER_PUBLIC_KEY'),
                $pdoDriverConstant('Mysql', 'MYSQL_ATTR_MULTI_STATEMENTS', 'ATTR_MULTI_STATEMENTS'),
                $pdoDriverConstant('Odbc', 'ODBC_ATTR_USE_CURSOR_LIBRARY', 'ATTR_USE_CURSOR_LIBRARY'),
                $pdoDriverConstant('Odbc', 'ODBC_ATTR_ASSUME_UTF8', 'ATTR_ASSUME_UTF8'),
                $pdoDriverConstant('Odbc', 'ODBC_SQL_USE_IF_NEEDED', 'SQL_USE_IF_NEEDED'),
                $pdoDriverConstant('Odbc', 'ODBC_SQL_USE_DRIVER', 'SQL_USE_DRIVER'),
                $pdoDriverConstant('Odbc', 'ODBC_SQL_USE_ODBC', 'SQL_USE_ODBC'),
                $pdoDriverConstant('Pgsql', 'PGSQL_ATTR_DISABLE_PREPARES', 'ATTR_DISABLE_PREPARES'),
                $pdoDriverConstant('Sqlite', 'SQLITE_ATTR_EXTENDED_RESULT_CODES', 'ATTR_EXTENDED_RESULT_CODES'),
                $pdoDriverConstant('Sqlite', 'SQLITE_ATTR_READONLY_STATEMENT', 'ATTR_READONLY_STATEMENT'),
                $pdoDriverConstant('Sqlite', 'SQLITE_DETERMINISTIC', 'DETERMINISTIC'),
                $pdoDriverConstant('Sqlite', 'SQLITE_OPEN_READONLY', 'OPEN_READONLY'),
                $pdoDriverConstant('Sqlite', 'SQLITE_OPEN_READWRITE', 'OPEN_READWRITE'),
                $pdoDriverConstant('Sqlite', 'SQLITE_OPEN_CREATE', 'OPEN_CREATE'),
            ],
        ],
        [
            RenameCastRector::class,
            PhpVersion::PHP_85,
            [
                new RenameCast(Int_::class, Int_::KIND_INTEGER, Int_::KIND_INT),
                new RenameCast(Bool_::class, Bool_::KIND_BOOLEAN, Bool_::KIND_BOOL),
                new RenameCast(Double::class, Double::KIND_DOUBLE, Double::KIND_FLOAT),
                new RenameCast(String_::class, String_::KIND_BINARY, String_::KIND_STRING),
            ],
        ],
        [
            RemoveFuncCallRector::class,
            PhpVersion::PHP_85,
            [
                'curl_close',
                'curl_share_close',
                'finfo_close',
                'imagedestroy',
                'xml_parser_free',
            ],
        ],
        [
            RenameConstantRector::class,
            PhpVersion::PHP_85,
            [
                'FILTER_DEFAULT' => 'FILTER_UNSAFE_RAW',
            ],
        ],
    ],
    'excludedConfigured' => [
        [
            RenameFunctionRector::class,
            PhpVersion::PHP_86,
            'Only in the deprecated per-version php86.php, which registers it without a PHP version bound.',
        ],
        [
            RemoveFuncCallArgRector::class,
            PhpVersion::PHP_86,
            'Only in the deprecated per-version php86.php, which registers it without a PHP version bound.',
        ],
    ],
    'excludedEntries' => [
        [
            RenameFunctionRector::class,
            PhpVersion::PHP_72,
            [
                'jpeg2wbmp' => 'imagecreatefromjpeg',
                'png2wbmp' => 'imagecreatefrompng',
            ],
            'Not aliases: the removed functions convert a file with five arguments, the new ones load it with one.',
        ],
        [
            RenameMethodRector::class,
            PhpVersion::PHP_85,
            [
                new MethodCallRename('PDO', 'pgsqlCopyFromArray', 'copyFromArray'),
                new MethodCallRename('PDO', 'pgsqlCopyFromFile', 'copyFromFile'),
                new MethodCallRename('PDO', 'pgsqlCopyToArray', 'copyToArray'),
                new MethodCallRename('PDO', 'pgsqlCopyToFile', 'copyToFile'),
                new MethodCallRename('PDO', 'pgsqlGetNotify', 'getNotify'),
                new MethodCallRename('PDO', 'pgsqlGetPid', 'getPid'),
                new MethodCallRename('PDO', 'pgsqlLOBCreate', 'lobCreate'),
                new MethodCallRename('PDO', 'pgsqlLOBOpen', 'lobOpen'),
                new MethodCallRename('PDO', 'pgsqlLOBUnlink', 'lobUnlink'),
                new MethodCallRename('PDO', 'sqliteCreateAggregate', 'createAggregate'),
                new MethodCallRename('PDO', 'sqliteCreateCollation', 'createCollation'),
                new MethodCallRename('PDO', 'sqliteCreateFunction', 'createFunction'),
            ],
            'Only the Pdo\\Pgsql and Pdo\\Sqlite subclasses declare the new methods; new PDO() returns a plain PDO.',
        ],
        [
            RenameClassConstFetchRector::class,
            PhpVersion::PHP_85,
            [$pdoDriverConstant('Sqlite', 'SQLITE_ATTR_OPEN_FLAGS', 'OPEN_FLAGS')],
            'The target constant does not exist: PHP declares Pdo\\Sqlite::ATTR_OPEN_FLAGS.',
        ],
    ],
];
