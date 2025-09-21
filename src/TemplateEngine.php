<?php

/**
 * Simple Template Engine
 * Handles template variable replacement for emails
 */
class TemplateEngine
{
    /**
     * Render template with variables
     */
    public function render($template, $variables)
    {
        $output = $template;
        
        // Replace simple variables {{variable}}
        foreach ($variables as $key => $value) {
            if ($value !== null) {
                $placeholder = '{{' . $key . '}}';
                $output = str_replace($placeholder, $value, $output);
            }
        }
        
        // Handle conditional blocks {{#variable}}...{{/variable}}
        $output = $this->handleConditionals($output, $variables);
        
        // Clean up any remaining unmatched placeholders
        $output = preg_replace('/\{\{[^}]+\}\}/', '', $output);
        
        return $output;
    }
    
    /**
     * Handle conditional template blocks
     */
    private function handleConditionals($template, $variables)
    {
        // Pattern for conditional blocks: {{#variable}}content{{/variable}}
        $pattern = '/\{\{#(\w+)\}\}(.*?)\{\{\/\1\}\}/s';
        
        return preg_replace_callback($pattern, function($matches) use ($variables) {
            $variable = $matches[1];
            $content = $matches[2];
            
            // If variable exists and is not empty, include the content
            if (isset($variables[$variable]) && !empty($variables[$variable])) {
                // Replace variables within the conditional content
                foreach ($variables as $key => $value) {
                    if ($value !== null) {
                        $placeholder = '{{' . $key . '}}';
                        $content = str_replace($placeholder, $value, $content);
                    }
                }
                return $content;
            }
            
            // Variable doesn't exist or is empty, exclude the content
            return '';
        }, $template);
    }
    
    /**
     * Escape HTML content
     */
    public function escape($content)
    {
        return htmlspecialchars($content, ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Format date for templates
     */
    public function formatDate($date, $format = 'Y-m-d')
    {
        if (is_string($date)) {
            $date = new DateTime($date);
        }
        
        return $date->format($format);
    }
}
