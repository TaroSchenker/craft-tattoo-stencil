<?php
declare(strict_types=1);

namespace designmyink\tattoostencil;

use Craft;
use craft\base\Plugin as BasePlugin;
use craft\web\twig\variables\CraftVariable;
use designmyink\tattoostencil\services\StencilService;
use designmyink\tattoostencil\variables\StencilVariable;
use yii\base\Event;

class Plugin extends BasePlugin
{
    public string $schemaVersion = '1.0.0';

    public function init(): void
    {
        parent::init();
        $this->setComponents(['stencil' => StencilService::class]);
        Event::on(CraftVariable::class, CraftVariable::EVENT_INIT, static function (Event $event): void {
            /** @var CraftVariable $variable */
            $variable = $event->sender;
            $variable->set('tattooStencil', StencilVariable::class);
        });
    }
}
