<?php

class Controller
{
    function index(): string
    {
        return 'index';
    }

    function show(int $id): string
    {
        return 'show-' . $id;
    }
}