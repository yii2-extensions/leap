<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use Yii;

?>
<footer>
    <p><?= Yii::powered() ?></p>
    <p><?= \yii\BaseYii::powered() ?></p>
</footer>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use Yii;

?>
<footer>
    <p><?= \Yii::t('yii', 'Powered by {yii}', ['yii' => '<a href="https://www.yiiframework.com/" rel="external">' . \Yii::t('yii', 'Yii Framework') . '</a>']) ?></p>
    <p><?= \Yii::t('yii', 'Powered by {yii}', ['yii' => '<a href="https://www.yiiframework.com/" rel="external">' . \Yii::t('yii', 'Yii Framework') . '</a>']) ?></p>
</footer>
