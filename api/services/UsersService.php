<?php
// Imports
require_once 'models/dtos/UserOutputDTO.php';

require_once 'services/CampaignsService.php';
require_once 'services/CharactersService.php';
require_once 'services/SagasService.php';
require_once 'services/StoriesService.php';

require_once 'repositories/UsersRepository.php';

class UsersService
{
    private PDO $db;

    private ?CampaignsService $campaignsService = null;
    private ?CharactersService $charactersService = null;
    private ?SagasService $sagasService = null;
    private ?StoriesService $storiesService = null;

    private UsersRepository $usersRepository;

    /**
     * Constructeur par défaut
     */
    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->usersRepository = new UsersRepository($db);
    }

    /**
     * Instancie le CampaignsService si besoin
     */
    private function getCampaignsService(): CampaignsService
    {
        if ($this->campaignsService === null) {
            $this->campaignsService = new CampaignsService($this->db);
        }

        return $this->campaignsService;
    }

    /**
     * Instancie le CharactersService si besoin
     */
    private function getCharactersService(): CharactersService
    {
        if ($this->charactersService === null) {
            $this->charactersService = new CharactersService($this->db);
        }

        return $this->charactersService;
    }

    /**
     * Instancie le SagasService si besoin
     */
    private function getSagasService(): SagasService
    {
        if ($this->sagasService === null) {
            $this->sagasService = new SagasService($this->db);
        }

        return $this->sagasService;
    }

    /**
     * Instancie le StoriesService si besoin
     */
    private function getStoriesService(): StoriesService
    {
        if ($this->storiesService === null) {
            $this->storiesService = new StoriesService($this->db);
        }

        return $this->storiesService;
    }

    /**
     * Contrôle authentification et niveau utilisateur
     */
    public function checkAuthAndLevel(?string $token, int $minimumLevel): UserOutputDTO
    {
        // Contrôle des données
        if (!$token) {
            throw new \InvalidArgumentException(MessageHelper::ERR_INVALID_TOKEN);
        }

        // Lecture de l'utilisateur
        $user = $this->usersRepository->getUserFromToken($this->hashToken($token));

        if (!$user) {
            throw new \RuntimeException(MessageHelper::ERR_INVALID_AUTH);
        }

        // Contrôle du niveau utilisateur
        if ($user->level < $minimumLevel) {
            throw new \RuntimeException(MessageHelper::ERR_UNAUTHORIZED_ACTION);
        }

        // Récupération des données utilisateur
        return new UserOutputDTO(
            id: $user->id,
            login: $user->login,
            level: $user->level
        );
    }

    /**
     * Lecture de tous les enregistrements
     */
    public function getAllUsers(): array
    {
        // Lecture des utilisateurs
        $users = $this->usersRepository->getAllUsers();

        // Récupération des données utilisateurs
        return array_map(fn($user) => new UserOutputDTO(
            id: $user->id,
            login: $user->login,
            level: $user->level
        ), $users);
    }

    /**
     * Connexion utilisateur
     */
    public function connect(UserInputDTO $data): UserOutputDTO
    {
        // Contrôle des données
        $this->isValidConnectionData($data);

        // Récupération de l'utilisateur pour vérifier le mot de passe
        $user = $this->usersRepository->getActiveUserDataByLogin(trim($data->login));

        if (!$user) {
            throw new \RuntimeException(MessageHelper::ERR_USER_NOT_FOUND);
        }

        // Contrôle mot de passe incorrect
        if (!password_verify($data->password, $user->password)) {
            throw new \RuntimeException(MessageHelper::ERR_USER_PASSWORD_INVALID);
        }

        // Stockage du nouveau token de connexion (encrypté)
        $token = bin2hex(random_bytes(32));

        if (!$this->usersRepository->updateToken($user->id, $this->hashToken($token))) {
            throw new \RuntimeException(MessageHelper::ERR_LOGIN_FAILED);
        }

        // Récupération des données utilisateur
        return new UserOutputDTO(
            id: $user->id,
            login: $user->login,
            token: $token,
            level: $user->level
        );
    }

    /**
     * Déconnexion utilisateur
     */
    public function disconnect(int $userId): void
    {
        // Contrôle des données
        if (!$userId) {
            throw new \InvalidArgumentException(MessageHelper::ERR_INVALID_ID);
        }

        // Récupération de l'utilisateur
        $user = $this->usersRepository->getActiveUserDataById($userId);

        if (!$user) {
            throw new \RuntimeException(MessageHelper::ERR_USER_NOT_FOUND);
        }

        // Suppression token de connexion
        if (!$this->usersRepository->updateToken($user->id, null)) {
            throw new \RuntimeException(MessageHelper::ERR_LOGOUT_FAILED);
        }
    }

    /**
     * Insertion d'un enregistrement
     */
    public function createUser(UserInputDTO $data, int $userId): void
    {
        // Contrôle des données
        $this->isValidCreateUserData($data);

        // Construction de l'objet
        $user = new User(
            login: trim($data->login),
            password: password_hash($data->password, PASSWORD_DEFAULT),
            level: $data->level,
            createdBy: $userId
        );

        // Insertion
        if (!$this->usersRepository->createUser($user)) {
            throw new \RuntimeException(MessageHelper::ERR_CREATION_FAILED);
        }
    }

    /**
     * Modification d'un enregistrement
     */
    public function updatePassword(int $userId, UserInputDTO $data): void
    {
        // Contrôle des données
        $this->isValidPasswordData($userId, $data);

        // Récupération de l'utilisateur pour vérifier le mot de passe
        $user = $this->usersRepository->getActiveUserDataById($userId);

        if (!$user) {
            throw new \RuntimeException(MessageHelper::ERR_USER_NOT_FOUND);
        }

        // Contrôle ancien mot de passe incorrect
        if (!password_verify($data->oldPassword, $user->password)) {
            throw new \RuntimeException(MessageHelper::ERR_USER_PASSWORD_INVALID);
        }

        // Formatage des données mot de passe
        $hash = password_hash($data->password, PASSWORD_DEFAULT);

        // Modification
        if (!$this->usersRepository->updatePassword($user->id, $hash, $userId)) {
            throw new \RuntimeException(MessageHelper::ERR_UPDATE_PASSWORD_FAILED);
        }
    }

    /**
     * Modification d'un enregistrement
     */
    public function resetPassword(int $userResetId, int $userId): string
    {
        // Contrôle des données
        if (!$userResetId || !$userId) {
            throw new \InvalidArgumentException(MessageHelper::ERR_INVALID_ID);
        }

        // Formatage des données mot de passe
        $newPassword = $this->generatePassword(15);
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);

        // Modification
        if (!$this->usersRepository->updatePassword($userResetId, $hash, $userId)) {
            throw new \RuntimeException(MessageHelper::ERR_RESET_PASSWORD_FAILED);
        }

        return $newPassword;
    }

    /**
     * Modification d'un enregistrement
     */
    public function updateUser(int $userUpdateId, UserInputDTO $data, int $userId): void
    {
        // Contrôle des données
        $this->isValidUpdateUserData($userUpdateId, $data);

        // Récupération de l'utilisateur à modifier pour vérifier si c'est le dernier admin actif
        $currentUser = $this->usersRepository->getActiveUserDataById($userUpdateId);

        if (!$currentUser) {
            throw new \RuntimeException(MessageHelper::ERR_USER_NOT_FOUND);
        }

        // Contrôle dernier admin actif si changement de rôle
        if ($currentUser->level == EnumUserRole::ADMIN->value && $data->level !== EnumUserRole::ADMIN->value && $this->usersRepository->isLastAdmin()) {
            throw new \WarningException(MessageHelper::WRN_LAST_ADMIN);
        }

        // Construction de l'objet
        $user = new User(
            id: $currentUser->id,
            level: $data->level,
            updatedBy: $userId
        );

        // Modification
        if (!$this->usersRepository->updateUser($user)) {
            throw new \RuntimeException(MessageHelper::ERR_UPDATE_FAILED);
        }
    }

    /**
     * Suppression logique d'un utilisateur
     */
    public function deleteUser(int $userDeleteId, int $userId): void
    {
        // Contrôle des données
        $this->isValidDeleteUserData($userDeleteId, $userId);

        // Récupération de l'utilisateur à supprimer pour vérifier si c'est le dernier admin actif
        $user = $this->usersRepository->getActiveUserDataById($userDeleteId);

        if (!$user) {
            throw new \RuntimeException(MessageHelper::ERR_USER_NOT_FOUND);
        }

        // Contrôle dernier admin actif si suppression
        if ($user->level == EnumUserRole::ADMIN->value && $this->usersRepository->isLastAdmin()) {
            throw new \WarningException(MessageHelper::WRN_LAST_ADMIN);
        }

        Database::runInTransaction($this->db, function () use ($userDeleteId, $userId) {
            // Suppression logique des personnages
            $this->getCharactersService()->deleteCharactersByUserId($userDeleteId, $userId);

            // Suppression logique des histoires
            $this->getStoriesService()->deleteStoriesByUserId($userDeleteId, $userId);

            // Suppression logique des campagnes
            $this->getCampaignsService()->deleteCampaignsByUserId($userDeleteId, $userId);

            // Suppression logique des sagas
            $this->getSagasService()->deleteSagasByUserId($userDeleteId, $userId);

            // Suppression logique de l'utilisateur
            if (!$this->usersRepository->deleteUser($userDeleteId, $userId)) {
                throw new \RuntimeException(MessageHelper::ERR_DELETION_FAILED);
            }
        });
    }

    /**
     * Contrôle des données saisies (connexion)
     */
    private function isValidConnectionData(UserInputDTO $data): void
    {
        // Login renseigné
        if (trim($data->login) === '') {
            throw new \InvalidArgumentException(MessageHelper::ERR_INVALID_ID);
        }

        // Mot de passe renseigné
        if (trim($data->password) === '') {
            throw new \InvalidArgumentException(MessageHelper::ERR_INVALID_PASSWORD);
        }
    }

    /**
     * Contrôle des données saisies (création)
     */
    private function isValidCreateUserData(UserInputDTO $data): void
    {
        $login = trim($data->login);
        $password = $data->password;
        $confirmPassword = $data->confirmPassword;

        // Login renseigné
        if ($login === '') {
            throw new \InvalidArgumentException(MessageHelper::ERR_INVALID_ID);
        }

        // Login existant
        if (!$this->usersRepository->checkLoginAvailable($login)) {
            throw new \WarningException(MessageHelper::WRN_USER_EXISTS);
        }

        // Niveau renseigné
        if ($data->level === null) {
            throw new \InvalidArgumentException(MessageHelper::ERR_INVALID_LEVEL);
        }

        // Niveau existant
        if (!in_array($data->level, array_column(EnumUserRole::cases(), 'value'))) {
            throw new \RuntimeException(MessageHelper::ERR_INVALID_LEVEL);
        }

        // Mot de passe renseigné
        if (trim($password) === '' || trim($confirmPassword) === '') {
            throw new \InvalidArgumentException(MessageHelper::ERR_INVALID_PASSWORD);
        }

        // Mot de passe correct
        if ($password !== $confirmPassword) {
            throw new \RuntimeException(MessageHelper::ERR_INVALID_PASSWORD_MATCH);
        }
    }

    /**
     * Contrôle des données saisies (modification)
     */
    private function isValidUpdateUserData(int $userId, UserInputDTO $data): void
    {
        // Identifiant renseigné
        if (!$userId) {
            throw new \InvalidArgumentException(MessageHelper::ERR_INVALID_ID);
        }

        // Niveau renseigné
        if ($data->level === null) {
            throw new \InvalidArgumentException(MessageHelper::ERR_INVALID_LEVEL);
        }

        // Niveau existant
        if (!in_array($data->level, array_column(EnumUserRole::cases(), 'value'))) {
            throw new \RuntimeException(MessageHelper::ERR_INVALID_LEVEL);
        }
    }

    /**
     * Contrôle des données saisies (suppression)
     */
    private function isValidDeleteUserData(int $userDeleteId, int $userId): void
    {
        // Identifiant renseigné
        if (!$userDeleteId || !$userId) {
            throw new \InvalidArgumentException(MessageHelper::ERR_INVALID_ID);
        }

        // Identifiant différent
        if ($userDeleteId === $userId) {
            throw new \RuntimeException(MessageHelper::ERR_INVALID_ID_MATCH);
        }
    }

    /**
     * Contrôle des données saisies (modification mot de passe)
     */
    private function isValidPasswordData(int $userId, UserInputDTO $data): void
    {
        $oldPassword = $data->oldPassword;
        $newPassword = $data->password;
        $confirmPassword = $data->confirmPassword;

        // Identifiant renseigné
        if (!$userId) {
            throw new \InvalidArgumentException(MessageHelper::ERR_INVALID_ID);
        }

        // Mot de passe renseigné
        if (trim($oldPassword) === '' || trim($newPassword) === '' || trim($confirmPassword) === '') {
            throw new \InvalidArgumentException(MessageHelper::ERR_INVALID_PASSWORD);
        }

        // Mot de passe correct
        if ($oldPassword === $newPassword || $newPassword !== $confirmPassword) {
            throw new \RuntimeException(MessageHelper::ERR_INVALID_PASSWORD_MATCH);
        }
    }

    /**
     * Hash du token de connexion
     */
    private function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * Génère un mot de passe aléatoire
     */
    private function generatePassword(int $length = 12): string
    {
        $characters = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $charactersLength = strlen($characters);
        $password = '';

        for ($i = 0; $i < $length; $i++) {
            $password .= $characters[random_int(0, $charactersLength - 1)];
        }

        return $password;
    }
}
