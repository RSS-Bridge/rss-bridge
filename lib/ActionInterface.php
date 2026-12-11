<?php

declare(strict_types=1);

interface ActionInterface
{
    public function __invoke(Request $request): Response;
}
