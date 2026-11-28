<?php

namespace App\Enums;

enum MenuItemType: string
{
    case Page = 'page';
    case Link = 'link';
    case Label = 'label';
}
