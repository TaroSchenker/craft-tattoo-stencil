<?php
declare(strict_types=1);

namespace designmyink\tattoostencil\variables;

use designmyink\tattoostencil\services\StencilService;

class StencilVariable
{
    private StencilService $service;

    public function __construct(?StencilService $service = null)
    {
        $this->service = $service ?? new StencilService();
    }

    public function calculateStencil(float $w, float $h, int $dpi = 300): array
    {
        return $this->service->calculateStencil($w, $h, $dpi);
    }

    public function calculateLimbWrap(float $w, float $circ): array
    {
        return $this->service->calculateLimbWrap($w, $circ);
    }

    public function render(string $theme = 'paper'): string
    {
        return $this->service->render($theme);
    }
}
