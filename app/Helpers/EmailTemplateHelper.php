<?php

namespace App\Helpers;

use App\Models\EmailTemplate;

class EmailTemplateHelper
{
    /**
     * Extract dynamic variables from email template description.
     */
    public static function getVariables(string $templateName): array
    {
        $template = EmailTemplate::where('name', $templateName)->first();

        if (! $template || empty($template->description)) {
            return [];
        }

        preg_match_all('/\{[a-zA-Z0-9_]+\}/', $template->description, $matches);
        $variables = [];

        foreach ($matches[0] as $var) {
            $label = ucfirst(str_replace('_', ' ', trim($var, '{}')));
            $variables[$var] = $label;
        }

        return $variables;
    }
}
