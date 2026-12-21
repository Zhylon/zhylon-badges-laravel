<?php

namespace Zhylon\BadgesLaravel;

interface BadgeSource
{
    public function resolve(): BadgeValue;
}
