<?php

class View
{
    function render(string $template): string
    {
        return $template;
    }

    function partial(string $name): string
    {
        return 'partial-' . $name;
    }
}