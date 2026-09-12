<?php

namespace App\Controller\Settings;

use App\Menu\SettingsMenuBuilder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class RedirectToFirstSettingAction extends AbstractController {

    #[Route('/settings', name: 'settings')]
    #[IsGranted('ROLE_ADMIN')]
    public function __invoke(SettingsMenuBuilder $builder): RedirectResponse {
        $menu = $builder->settingsMenu();
        $item = $menu->getFirstChild();

        return $this->redirect($item->getUri());
    }
}