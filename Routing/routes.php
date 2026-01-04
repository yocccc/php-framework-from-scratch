<?php

use Database\DataAccess\Implementations\ComputerPartDAOImpl;
use Database\DataAccess\Implementations\UserDAOImpl;
use Helpers\ValidationHelper;
use Response\HTTPRenderer;
use Response\Render\HTMLRenderer;
use Response\Render\JSONRenderer;
use Response\Render\RedirectRenderer;
use Types\ValueType;
use Models\ComputerPart;
use Models\User;
use Helpers\Authenticate;
use Response\FlashData;
use Exceptions\AuthenticationFailureException;
use Routing\Route;

return [
    'random/part' => Route::create(
        'random/part',
        function (): HTTPRenderer {
            $partDao = new ComputerPartDAOImpl();
            $part = $partDao->getRandom();

            if ($part === null) throw new Exception('No parts are available!');

            return new HTMLRenderer('component/computer-part-card', ['part' => $part]);
        }
    ),
    'parts' => Route::create(
        'parts',
        function (): HTTPRenderer {
            $id = ValidationHelper::integer($_GET['id'] ?? null);

            $partDao = new ComputerPartDAOImpl();
            $part = $partDao->getById($id);

            if ($part === null) throw new Exception('Specified part was not found!');

            return new HTMLRenderer('component/computer-part-card', ['part' => $part]);
        }
    ),
    'api/random/part' => Route::create(
        'api/random/part',
        function (): HTTPRenderer {
            $partDao = new ComputerPartDAOImpl();
            $part = $partDao->getRandom();

            if ($part === null) throw new Exception('No parts are available!');
            return new JSONRenderer(['part' => $part]);
        }
    ),
    'api/parts' => Route::create('api/parts', function () {
        $id = ValidationHelper::integer($_GET['id'] ?? null);

        $partDao = new ComputerPartDAOImpl();
        $part = $partDao->getById($id);

        if ($part === null) throw new Exception('Specified part was not found!');
        return new JSONRenderer(['part' => $part]);
    }),
    'update/part' => Route::create(
        'update/part',
        function (): HTTPRenderer {
            $user = Authenticate::getAuthenticatedUser();
            $part = null;
            $partDao = new ComputerPartDAOImpl();
            if (isset($_GET['id'])) {
                $id = ValidationHelper::integer($_GET['id']);
                $part = $partDao->getById($id);
                if ($user->getId() !== $part->getSubmittedById()) {
                    FlashData::setFlashData('error', 'Only the author can edit this computer part.');
                    return new RedirectRenderer('register');
                }
            }
            return new HTMLRenderer('component/update-computer-part', ['part' => $part]);
        }
    )->setMiddleware(['auth']),
    'form/update/part' =>  Route::create(
        'form/update/part',
        function (): HTTPRenderer {
            try {
                if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                    throw new Exception('Invalid request method!');
                }

                $required_fields = [
                    'name' => ValueType::STRING,
                    'type' => ValueType::STRING,
                    'brand' => ValueType::STRING,
                    'modelNumber' => ValueType::STRING,
                    'releaseDate' => ValueType::DATE,
                    'description' => ValueType::STRING,
                    'performanceScore' => ValueType::INT,
                    'marketPrice' => ValueType::FLOAT,
                    'rsm' => ValueType::FLOAT,
                    'powerConsumptionW' => ValueType::FLOAT,
                    'lengthM' => ValueType::FLOAT,
                    'widthM' => ValueType::FLOAT,
                    'heightM' => ValueType::FLOAT,
                    'lifespan' => ValueType::INT,
                ];

                $partDao = new ComputerPartDAOImpl();

                // 入力に対する単純なバリデーション。
                $validatedData = ValidationHelper::validateFields($required_fields, $_POST);


                $user = Authenticate::getAuthenticatedUser();

                if (isset($_POST['id'])) {
                    $validatedData['id'] = ValidationHelper::integer($_POST['id']);

                    $currentPart = $partDao->getById($_POST['id']);
                    if ($currentPart === null || $user->getId() !== $currentPart->getSubmittedById()) {
                        return new JSONRenderer(['status' => 'error', 'message' => 'Invalid Data Permissions!']);
                    }
                }

                $validatedData['submitted_by_id'] = $user->getId();

                // 名前付き引数を持つ新しいComputerPartオブジェクトの作成＋アンパッキング
                $part = new ComputerPart(...$validatedData);

                error_log(json_encode($part->toArray(), JSON_PRETTY_PRINT));

                // createOrUpdateを使ってもいい
                if (isset($validatedData['id'])) $success = $partDao->update($part);
                else $success = $partDao->create($part);

                if (!$success) {
                    throw new Exception('Database update failed!');
                }

                return new JSONRenderer(['status' => 'success', 'message' => 'Part updated successfully']);
            } catch (\InvalidArgumentException $e) {
                error_log($e->getMessage());
                return new JSONRenderer(['status' => 'error', 'message' => 'Invalid data.']);
            } catch (Exception $e) {
                error_log($e->getMessage());
                return new JSONRenderer(['status' => 'error', 'message' => 'An error occurred.']);
            }
        },
    )->setMiddleware(['auth']),
    'register' => Route::create(
        'register',
        function (): HTTPRenderer {
            return new HTMLRenderer('page/register');
        }
    )->setMiddleware(['guest']),
    'form/register' =>  Route::create(
        'form/register',
        function (): HTTPRenderer {
            try {
                if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('Invalid request method!');

                $required_fields = [
                    'username' => ValueType::STRING,
                    'email' => ValueType::EMAIL,
                    'password' => ValueType::PASSWORD,
                    'confirm_password' => ValueType::PASSWORD,
                    'company' => ValueType::STRING,
                ];

                $userDao = new UserDAOImpl();

                // シンプルな検証
                $validatedData = ValidationHelper::validateFields($required_fields, $_POST);

                if ($validatedData['confirm_password'] !== $validatedData['password']) {
                    FlashData::setFlashData('error', 'Invalid Password!');
                    return new RedirectRenderer('register');
                }

                // Eメールがすでに使用されていないか確認
                if ($userDao->getByEmail($validatedData['email'])) {
                    FlashData::setFlashData('error', 'Email is already in use!');
                    return new RedirectRenderer('register');
                }
                $user = new User(
                    username: $validatedData['username'],
                    email: $validatedData['email'],
                    company: $validatedData['company']
                );

                $success = $userDao->create($user, $validatedData['password']);

                if (!$success) throw new Exception('Failed to create new user!');

                // ログイン状態にしておく
                Authenticate::loginAsUser($user);

                FlashData::setFlashData('success', 'Account successfully created.');
                return new RedirectRenderer('random/part');
            } catch (\InvalidArgumentException $e) {
                error_log($e->getMessage());

                FlashData::setFlashData('error', $e->getMessage());
                return new RedirectRenderer('register');
            } catch (Exception $e) {
                error_log($e->getMessage());

                FlashData::setFlashData('error', 'An error occurred.');
                return new RedirectRenderer('register');
            }
        }
    )->setMiddleware(['guest']),

    'logout' => Route::create(
        'logout',
        function (): HTTPRenderer {
            Authenticate::logoutUser();
            FlashData::setFlashData('success', 'Logged out.');
            return new RedirectRenderer('random/part');
        }
    )->setMiddleware(['auth']),

    'login' => Route::create(
        'login',
        function (): HTTPRenderer {

            return new HTMLRenderer('page/login');
        }
    )->setMiddleware(['guest']),
    'form/login' =>  Route::create(
        'form/login',
        function (): HTTPRenderer {

            try {
                if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('Invalid request method!');

                $required_fields = [
                    'email' => ValueType::EMAIL,
                    'password' => ValueType::STRING,
                ];

                $validatedData = ValidationHelper::validateFields($required_fields, $_POST);

                Authenticate::authenticate($validatedData['email'], $validatedData['password']);

                FlashData::setFlashData('success', 'Logged in successfully.');
                return new RedirectRenderer('update/part');
            } catch (AuthenticationFailureException $e) {
                error_log($e->getMessage());

                FlashData::setFlashData('error', 'Failed to login, wrong email and/or password.');
                return new RedirectRenderer('login');
            } catch (\InvalidArgumentException $e) {
                error_log($e->getMessage());

                FlashData::setFlashData('error', 'Invalid Data.');
                return new RedirectRenderer('login');
            } catch (Exception $e) {
                error_log($e->getMessage());

                FlashData::setFlashData('error', 'An error occurred.');
                return new RedirectRenderer('login');
            }
        }
    )->setMiddleware(['guest']),

];
