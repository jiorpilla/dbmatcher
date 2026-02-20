<?php

namespace App\Controller;

use App\Dto\ConnectionConfig;
use App\Form\ConnectionType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Doctrine\DBAL\DriverManager;

class ConnectionController extends AbstractController
{
    #[Route('/', name: 'app_config')]
    public function index(Request $request): Response
    {
        $session = $request->getSession();

        $mainConfig = $session->get('main_db') ?? new ConnectionConfig();
        $targetConfig = $session->get('target_db') ?? new ConnectionConfig();

        $mainForm = $this->createForm(ConnectionType::class, $mainConfig, [
            'action' => $this->generateUrl('app_config_save', ['type' => 'main']),
            'attr' => ['id' => 'main-db-form']
        ]);
        $targetForm = $this->createForm(ConnectionType::class, $targetConfig, [
            'action' => $this->generateUrl('app_config_save', ['type' => 'target']),
            'attr' => ['id' => 'target-db-form']
        ]);

        return $this->render('connection/index.html.twig', [
            'mainForm' => $mainForm->createView(),
            'targetForm' => $targetForm->createView(),
            'mainConnected' => $this->testConnection($mainConfig),
            'targetConnected' => $this->testConnection($targetConfig),
        ]);
    }

    #[Route('/save/{type}', name: 'app_config_save', methods: ['POST'])]
    public function save(Request $request, string $type): Response
    {
        $session = $request->getSession();
        $config = new ConnectionConfig();
        $form = $this->createForm(ConnectionType::class, $config);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $sessionKey = ($type === 'main') ? 'main_db' : 'target_db';
            $session->set($sessionKey, $form->getData());
            $this->addFlash('success', ucfirst($type) . ' database configuration saved.');
        }

        return $this->redirectToRoute('app_config');
    }

    private function testConnection(ConnectionConfig $config): bool
    {
        if (empty($config->dbname)) {
            return false;
        }

        try {
            $params = [
                'dbname' => $config->dbname,
                'user' => $config->user,
                'password' => $config->password,
                'host' => $config->host,
                'port' => $config->port,
                'driver' => $config->driver,
            ];
            $conn = DriverManager::getConnection($params);
            try {
                // Forcing connection check
                $conn->getNativeConnection();
                return true;
            } finally {
                $conn->close();
            }
        } catch (\Exception $e) {
            return false;
        }
    }
}
