<?php

namespace App\Enums;

enum MenuLocation: string
{
    case Main = 'main';
    case Mobile = 'mobile';
    case Footer = 'footer';
    case Topbar = 'topbar';
    case Offers = 'offers';
}
