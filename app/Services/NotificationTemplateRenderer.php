<?php

namespace App\Services;

class NotificationTemplateRenderer
{
    public function render(string $template, array $vars): string
    {
        $replace = [];
        foreach ($vars as $k => $v) {
            $replace['{'.$k.'}'] = is_scalar($v) ? (string)$v : json_encode($v);
        }
        return strtr($template, $replace);
    }
}
