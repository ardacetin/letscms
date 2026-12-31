<?php

namespace App\Enums;

use MyCLabs\Enum\Enum;

/**
 * Twill rol listesi. Anahtarlar veritabanına yazılır ve Twill'in yetki
 * kapılarıyla eşleşir; değerler panelde görünür.
 */
class PanelRole extends Enum
{
    public const VIEWONLY = 'Görüntüleyici';

    public const PUBLISHER = 'Editör';

    public const ADMIN = 'Yönetici';
}
