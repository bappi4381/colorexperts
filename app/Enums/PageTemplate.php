<?php

namespace App\Enums;

enum PageTemplate: string
{
    case Home = 'home';
    case Service = 'service';
    case Pricing = 'pricing';
    case Standard = 'standard';
    case Contact = 'contact';
}
