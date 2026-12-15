<?php
declare(strict_types=1);

use Cake\Routing\Route\DashedRoute;
use Cake\Routing\RouteBuilder;

return static function (RouteBuilder $routes): void {
    $routes->setRouteClass(DashedRoute::class);
    $routes->scope('/', static function (RouteBuilder $routes): void {
        $routes->connect('/', ['controller' => 'Dashboard', 'action' => 'index'])->setMethods(['GET']);
        $routes->connect('/users/login', ['controller' => 'Users', 'action' => 'login'])->setMethods(['GET', 'POST']);
        $routes->connect('/users/logout', ['controller' => 'Users', 'action' => 'logout'])->setMethods(['POST']);
        $routes->connect('/registro', ['controller' => 'Registration', 'action' => 'index'])->setMethods(['GET', 'POST']);
        $routes->connect('/registro/verificar', ['controller' => 'Registration', 'action' => 'verify'])->setMethods(['GET', 'POST']);
        $routes->connect('/mi-cuenta', ['controller' => 'Account', 'action' => 'index'])->setMethods(['GET', 'POST']);
        $routes->connect('/mi-cuenta/foto', ['controller' => 'Account', 'action' => 'photo'])->setMethods(['GET']);
        $routes->connect('/recuperar-acceso', ['controller' => 'Account', 'action' => 'recover'])->setMethods(['GET', 'POST']);
        foreach ([
            'Trainer' => [
                ['/trainer', 'index', ['GET']], ['/trainer/routines', 'routines', ['GET']],
                ['/trainer/demo', 'demo', ['GET', 'POST']],
                ['/trainer/routines/add', 'selectRoutineAthlete', ['GET']],
                ['/trainer/athletes/{id}', 'athlete', ['GET']], ['/trainer/athletes/{id}/routines/add', 'addRoutine', ['GET', 'POST']],
                ['/trainer/athletes/{id}/intake', 'reviewIntake', ['POST']],
                ['/trainer/sessions/{id}', 'session', ['GET']],
                ['/trainer/routines/{id}', 'routine', ['GET']], ['/trainer/routines/{id}/edit', 'editRoutine', ['GET', 'POST']],
                ['/trainer/routines/{id}/retire', 'retire', ['POST']], ['/trainer/routines/{id}/close', 'close', ['POST']],
                ['/trainer/routines/{id}/return', 'confirmReturn', ['POST']],
                ['/trainer/routines/{id}/return/cancel-auto', 'cancelAutoReturn', ['POST']],
                ['/trainer/routines/{id}/evaluate', 'evaluate', ['POST']], ['/trainer/evaluations', 'evaluations', ['GET']],
                ['/trainer/evaluations/athletes/{id}', 'weeklyReview', ['GET']],
                ['/trainer/evaluations/{id}', 'evaluation', ['GET']], ['/trainer/evaluations/{id}/approve', 'approve', ['POST']],
                ['/trainer/evaluations/{id}/review', 'resolveReview', ['POST']],
                ['/trainer/corrections', 'corrections', ['GET']], ['/trainer/corrections/{id}', 'correction', ['GET', 'POST']],
                ['/trainer/exercises', 'exercises', ['GET']], ['/trainer/exercises/{id}', 'exercise', ['GET']],
            ],
            'Athlete' => [
                ['/athlete', 'index', ['GET']], ['/athlete/routines', 'routines', ['GET']], ['/athlete/routines/{id}', 'routine', ['GET']],
                ['/athlete/routines/add', 'addRoutine', ['GET', 'POST']], ['/athlete/routines/{id}/edit', 'editRoutine', ['GET', 'POST']],
                ['/athlete/routines/{id}/sessions/add', 'capture', ['GET', 'POST']], ['/athlete/history', 'history', ['GET']],
                ['/athlete/sessions/{id}', 'session', ['GET']], ['/athlete/sessions/{id}/correct', 'correct', ['GET', 'POST']],
                ['/athlete/exercises', 'exercises', ['GET']], ['/athlete/exercises/{id}', 'exercise', ['GET']],
            ],
            'TrainingAdmin' => [
                ['/routines/add', 'addRoutine', ['GET', 'POST']], ['/routines/edit/{id}', 'editRoutine', ['GET', 'POST']],
                ['/training-audit', 'index', ['GET']], ['/training-audit/athletes/{id}', 'athlete', ['GET']],
                ['/training-audit/athletes/{id}/assign', 'assign', ['POST']], ['/training-audit/evaluations/{id}', 'evaluation', ['GET']],
                ['/training-audit/sessions/{id}', 'session', ['GET']],
            ],
        ] as $controller => $definitions) {
            foreach ($definitions as [$path, $action, $methods]) {
                $route = $routes->connect($path, compact('controller', 'action'))->setMethods($methods);
                if (str_contains($path, '{id}')) {
                    $route->setPass(['id'])->setPatterns(['id' => '\d+']);
                }
            }
        }
        $routes->connect('/exercises/by-muscle-group', ['controller' => 'Exercises', 'action' => 'byMuscleGroup'])->setMethods(['GET']);
        $routes->connect('/users/athletes-by-archetype/{archetypeId}', ['controller' => 'Users', 'action' => 'athletesByArchetype'])
            ->setPass(['archetypeId'])->setPatterns(['archetypeId' => '\d+'])->setMethods(['GET']);
        $routes->connect('/routine-exercises/by-routine/{routineId}', ['controller' => 'RoutineExercises', 'action' => 'byRoutine'])
            ->setPass(['routineId'])->setPatterns(['routineId' => '\d+'])->setMethods(['GET']);
        foreach ([
            'archetypes' => 'Archetypes', 'users' => 'Users', 'objectives' => 'Objectives',
            'exercises' => 'Exercises', 'routines' => 'Routines', 'routine-exercises' => 'RoutineExercises', 'workout-logs' => 'WorkoutLogs',
        ] as $path => $controller) {
            $routes->connect('/' . $path, ['controller' => $controller, 'action' => 'index'])->setMethods(['GET']);
            $routes->connect('/' . $path . '/view/{id}', ['controller' => $controller, 'action' => 'view'])->setPass(['id'])->setPatterns(['id' => '\d+'])->setMethods(['GET']);
            if ($controller === 'Archetypes') {
                continue;
            }
            if ($controller !== 'Routines') {
                $routes->connect('/' . $path . '/add', ['controller' => $controller, 'action' => 'add'])->setMethods(['GET', 'POST']);
                $routes->connect('/' . $path . '/edit/{id}', ['controller' => $controller, 'action' => 'edit'])->setPass(['id'])->setPatterns(['id' => '\d+'])->setMethods(['GET', 'POST', 'PUT', 'PATCH']);
            }
            $routes->connect('/' . $path . '/delete/{id}', ['controller' => $controller, 'action' => 'delete'])->setPass(['id'])->setPatterns(['id' => '\d+'])->setMethods(['POST', 'DELETE']);
        }
    });
};
