<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\TrainingStore;

class DashboardController extends AppController
{
    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $routines = $this->fetchTable('Routines');
        $store = new TrainingStore();
        $includeDemo = $this->request->getQuery('demo') !== '0';
        $routineScope = ['Routines.status !=' => 'Completada', 'Routines.retiredAt IS' => null, 'Routines.closedAt IS' => null];
        if (!$includeDemo) {
            $routineScope['Routines.isDemo'] = false;
        }
        $latestSessions = 'FROM training_sessions s JOIN routines r ON r.id = s.routineId '
            . 'JOIN users u ON u.id = s.athleteId JOIN training_revisions v ON v.sessionId = s.id '
            . 'WHERE v.isVoid = 0 AND v.versionNo = '
            . '(SELECT MAX(prior.versionNo) FROM training_revisions prior WHERE prior.sessionId = s.id)'
            . ($includeDemo ? '' : ' AND r.isDemo = 0');
        $unassigned = 'SELECT COUNT(*) AS total FROM users u JOIN roles r ON r.id = u.roleId '
            . 'LEFT JOIN trainer_responsibilities tr ON tr.athleteId = u.id WHERE r.code = ? AND tr.athleteId IS NULL'
            . ($includeDemo ? '' : ' AND u.isDemo = 0');
        $stats = [
            'unassigned' => (int)$store->one($unassigned, ['ATHLETE'])['total'],
            'active' => $routines->find()->where($routineScope)->count(),
            'sessions' => (int)$store->one('SELECT COUNT(*) AS total ' . $latestSessions)['total'],
        ];
        $recentRoutines = $routines->find()->contain(['Athletes'])->where($routineScope)->orderBy(['Routines.updatedAt' => 'DESC', 'Routines.id' => 'DESC'])->limit(5)->all();
        $recentSessions = $store->all('SELECT s.id, s.trainedAt, r.title, r.isDemo, u.firstName, u.lastName ' . $latestSessions . ' ORDER BY s.trainedAt DESC, s.id DESC LIMIT 5');
        $this->set(compact('stats', 'recentRoutines', 'recentSessions', 'includeDemo'));
    }
}
