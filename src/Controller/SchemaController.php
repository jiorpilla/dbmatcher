<?php

namespace App\Controller;

use App\Dto\ConnectionConfig;
use App\Service\SchemaService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class SchemaController extends AbstractController
{
    public function __construct(
        private SchemaService $schemaService
    ) {
    }

    #[Route('/schema', name: 'app_schema')]
    public function index(Request $request): Response
    {
        $session = $request->getSession();
        $mainConfig = $session->get('main_db');
        $targetConfig = $session->get('target_db');

        if (!$mainConfig || !$targetConfig) {
            $this->addFlash('error', 'Please configure both MAIN and TARGET databases first.');
            return $this->redirectToRoute('app_config');
        }

        $mainTables = $this->schemaService->getTables($mainConfig);
        $targetTables = $this->schemaService->getTables($targetConfig);

        $tablesStatus = [];
        foreach ($mainTables as $tableName) {
            $existsInTarget = in_array($tableName, $targetTables);
            $matches = $existsInTarget ? $this->schemaService->compareTableSchema($mainConfig, $targetConfig, $tableName) : false;

            $tablesStatus[] = [
                'name' => $tableName,
                'exists' => $existsInTarget,
                'matches' => $matches,
            ];
        }

        return $this->render('schema/index.html.twig', [
            'tables' => $tablesStatus,
        ]);
    }

    #[Route('/schema/sync/{tableName}', name: 'app_schema_sync')]
    public function sync(Request $request, string $tableName): Response
    {
        $session = $request->getSession();
        $mainConfig = $session->get('main_db');
        $targetConfig = $session->get('target_db');

        if (!$mainConfig || !$targetConfig) {
            return $this->redirectToRoute('app_config');
        }

        try {
            $this->schemaService->syncTableSchema($mainConfig, $targetConfig, $tableName);
            $this->addFlash('success', "Schema for table '$tableName' synchronized successfully.");
        } catch (\Exception $e) {
            $this->addFlash('error', "Error syncing table '$tableName': " . $e->getMessage());
        }

        return $this->redirectToRoute('app_schema');
    }
}
