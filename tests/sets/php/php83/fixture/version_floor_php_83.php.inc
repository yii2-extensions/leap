<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\php\php83\fixture;

use PDO;
use yii\base\Component;
use yii\base\Model;
use yii\web\AssetBundle;

final class CatalogAsset83 extends AssetBundle
{
    public $css = array('catalog.css');
}

final class CatalogSearch83 extends Model
{
    public $query;
    public $page;

    public function config()
    {
        return array(
            'class' => 'yii\db\Connection',
            'attributes' => array(PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4'),
        );
    }

    public function normalize(array $params)
    {
        list($sort, $order) = explode(',', $params['sort']);
        $limit = isset($params['limit']) ? $params['limit'] : 20;

        if ($this->page === null) {
            $this->page = 1;
        }

        return array($sort, $order, $limit, strpos($this->query, '*') !== false, get_class($this));
    }

    public function rows($result)
    {
        return pg_numrows($result);
    }

    public function download($url)
    {
        $handle = curl_init($url);
        $body = curl_exec($handle);
        curl_close($handle);

        return array($body, (new Component())->hasProperty('title'));
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\php\php83\fixture;

use PDO;
use yii\base\Component;
use yii\base\Model;
use yii\web\AssetBundle;

final class CatalogAsset83 extends AssetBundle
{
    public $css = ['catalog.css'];
}

final class CatalogSearch83 extends Model
{
    public $query;
    public $page;

    public function config()
    {
        return [
            'class' => 'yii\db\Connection',
            'attributes' => [PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4'],
        ];
    }

    public function normalize(array $params)
    {
        [$sort, $order] = explode(',', $params['sort']);
        $limit = $params['limit'] ?? 20;

        $this->page ??= 1;

        return [$sort, $order, $limit, str_contains($this->query, '*'), self::class];
    }

    public function rows($result)
    {
        return pg_num_rows($result);
    }

    public function download($url)
    {
        $handle = curl_init($url);
        $body = curl_exec($handle);
        curl_close($handle);

        return [$body, (new Component())->hasProperty('title')];
    }
}

?>
