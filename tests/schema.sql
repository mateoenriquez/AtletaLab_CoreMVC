CREATE TABLE roles (
    id INTEGER PRIMARY KEY AUTOINCREMENT, code VARCHAR(20) NOT NULL UNIQUE, name VARCHAR(50) NOT NULL UNIQUE, description VARCHAR(200),
    createdAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE archetypes (
    id INTEGER PRIMARY KEY AUTOINCREMENT, code VARCHAR(20) NOT NULL UNIQUE, name VARCHAR(50) NOT NULL UNIQUE,
    incPercentage DECIMAL(5,2) NOT NULL, stagnationPenalty DECIMAL(5,2) NOT NULL, deloadPercentage DECIMAL(5,2) NOT NULL,
    maxFatigueThreshold DECIMAL(8,2) NOT NULL, rpeLimit DECIMAL(3,1) NOT NULL, plateauFailures INT NULL,
    createdAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT, email VARCHAR(200) NOT NULL UNIQUE, firstName VARCHAR(50) NOT NULL, lastName VARCHAR(50) NOT NULL,
    password VARCHAR(200) NOT NULL, birthDate DATE NOT NULL, roleId INTEGER NOT NULL REFERENCES roles(id), archetypeId INTEGER REFERENCES archetypes(id),
    isDemo BOOLEAN NOT NULL DEFAULT 0, username VARCHAR(30) UNIQUE, avatarInitial VARCHAR(8), avatarPhotoVersion CHAR(32),
    credentialVersion INT NOT NULL DEFAULT 0,
    createdAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE account_email_codes (
    userId INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    purpose VARCHAR(16) NOT NULL, selector CHAR(32) NOT NULL, digest CHAR(64) NOT NULL,
    issuedAt INTEGER NOT NULL, expiresAt INTEGER NOT NULL, attempts INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY (userId, purpose)
);
CREATE TABLE account_avatar_photos (
    userId INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
    content BLOB NOT NULL
);
CREATE TABLE objectives (
    id INTEGER PRIMARY KEY AUTOINCREMENT, code VARCHAR(20) NOT NULL UNIQUE, name VARCHAR(50) NOT NULL,
    targetRepMin INTEGER NOT NULL, targetRepMax INTEGER NOT NULL, minSuccessRate DECIMAL(5,2) NOT NULL, minDeficientRate DECIMAL(5,2) NULL,
    createdAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CHECK (targetRepMax >= targetRepMin)
);
CREATE TABLE athlete_registrations (
    email VARCHAR(200) PRIMARY KEY,
    firstName VARCHAR(50) NOT NULL, lastName VARCHAR(50) NOT NULL, birthDate DATE NOT NULL,
    passwordHash VARCHAR(200) NOT NULL, archetypeId INT NOT NULL, objectiveId INT NOT NULL,
    experienceMonths INT NOT NULL, weeklySessions INT NOT NULL,
    codeDigest CHAR(64) NOT NULL, selector CHAR(32) NOT NULL,
    attempts INTEGER NOT NULL DEFAULT 0, issuedAt INTEGER NOT NULL, expiresAt INTEGER NOT NULL
);
CREATE TABLE athlete_intakes (
    athleteId INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
    archetypeId INT NOT NULL REFERENCES archetypes(id), objectiveId INT NOT NULL REFERENCES objectives(id),
    experienceMonths INT NOT NULL, weeklySessions INT NOT NULL, registeredAt DATETIME NOT NULL,
    reviewedAt DATETIME NULL, reviewedBy INT NULL REFERENCES users(id)
);
CREATE TABLE exercises (
    id INTEGER PRIMARY KEY AUTOINCREMENT, code VARCHAR(20) NOT NULL UNIQUE, name VARCHAR(100) NOT NULL, muscleGroup VARCHAR(20) NOT NULL,
    fatigueCoefficient DECIMAL(4,2) NOT NULL, description VARCHAR(200),
    createdAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE routines (
    id INTEGER PRIMARY KEY AUTOINCREMENT, code VARCHAR(20) NOT NULL UNIQUE, title VARCHAR(100) NOT NULL, description TEXT,
    status VARCHAR(20) NOT NULL DEFAULT 'Activa', athleteId INTEGER NOT NULL REFERENCES users(id), trainerId INTEGER NULL REFERENCES users(id),
    objectiveId INTEGER NOT NULL REFERENCES objectives(id), effectivenessScore DECIMAL(5,2) DEFAULT 0.00, isBestPractice BOOLEAN DEFAULT 0,
    templateVersionId INT NULL REFERENCES program_templates(id),
    isDemo BOOLEAN NOT NULL DEFAULT 0,
    retiredAt DATETIME NULL,
    retiredBy INT NULL REFERENCES users(id),
    retireReason VARCHAR(300) NULL,
    closedAt DATETIME NULL,
    closeReason VARCHAR(20) NULL,
    finalEvaluationId INT NULL REFERENCES training_evaluations(id),
    createdAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP, CHECK (athleteId <> trainerId)
);
CREATE TABLE routine_exercises (
    id INTEGER PRIMARY KEY AUTOINCREMENT, targetSets INTEGER NOT NULL, targetReps INTEGER NOT NULL, currentWeight DECIMAL(6,2) NOT NULL,
    projectedWeight DECIMAL(6,2) NOT NULL,
    retiredAt DATETIME NULL,
    retiredBy INT NULL REFERENCES users(id),
    retireReason VARCHAR(300) NULL,
    routineId INTEGER NOT NULL REFERENCES routines(id), exerciseId INTEGER NOT NULL REFERENCES exercises(id)
);
CREATE TABLE workout_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT, setsCompleted INTEGER NOT NULL, repsAchieved INTEGER NOT NULL, weightUsed DECIMAL(6,2) NOT NULL,
    rpe DECIMAL(3,1) NOT NULL, loggedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP, routineExerciseId INTEGER NOT NULL REFERENCES routine_exercises(id)
);

CREATE TABLE IF NOT EXISTS trainer_responsibilities (
    athleteId INT PRIMARY KEY REFERENCES users(id),
    trainerId INT NOT NULL REFERENCES users(id),
    CONSTRAINT ck_trainer_responsibilities_distinct CHECK (athleteId <> trainerId)
);

CREATE TABLE IF NOT EXISTS responsibility_events (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    athleteId INT NOT NULL REFERENCES users(id),
    trainerId INT NOT NULL REFERENCES users(id),
    authorId INT NOT NULL REFERENCES users(id),
    reason VARCHAR(300) NOT NULL,
    recordedAt DATETIME NOT NULL
);

CREATE TABLE IF NOT EXISTS program_templates (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    code VARCHAR(30) NOT NULL,
    versionNo INT NOT NULL,
    title VARCHAR(100) NOT NULL,
    archetypeId INT NOT NULL REFERENCES archetypes(id),
    objectiveId INT NOT NULL REFERENCES objectives(id),
    isDemo BOOLEAN NOT NULL DEFAULT 0,
    isShared BOOLEAN NOT NULL DEFAULT 0,
    exercises JSON NOT NULL,
    UNIQUE (code, versionNo, isDemo)
);

CREATE TABLE IF NOT EXISTS program_drafts (
    athleteId INT PRIMARY KEY REFERENCES users(id),
    authorId INT NOT NULL REFERENCES users(id),
    templateId INT NOT NULL REFERENCES program_templates(id),
    savedAt DATETIME NOT NULL,
    payload TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS program_versions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    routineId INT NOT NULL REFERENCES routines(id),
    versionNo INT NOT NULL,
    authorId INT NOT NULL REFERENCES users(id),
    effectiveAt DATETIME NOT NULL,
    recordedAt DATETIME NOT NULL,
    reason VARCHAR(300) NOT NULL,
    snapshot JSON NOT NULL,
    UNIQUE (routineId, versionNo)
);

CREATE TABLE IF NOT EXISTS training_sessions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    routineId INT NOT NULL REFERENCES routines(id),
    athleteId INT NOT NULL REFERENCES users(id),
    trainedAt DATETIME NOT NULL,
    recordedAt DATETIME NOT NULL,
    submissionKey VARCHAR(64) NOT NULL UNIQUE
);

CREATE INDEX idx_program_versions_effective ON program_versions (routineId, effectiveAt, versionNo);
CREATE INDEX idx_training_sessions_athlete_date ON training_sessions (athleteId, trainedAt, id);

CREATE TABLE IF NOT EXISTS training_revisions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    sessionId INT NOT NULL REFERENCES training_sessions(id),
    versionNo INT NOT NULL,
    planVersionId INT NOT NULL REFERENCES program_versions(id),
    authorId INT NOT NULL REFERENCES users(id),
    recordedAt DATETIME NOT NULL,
    reason VARCHAR(300) NOT NULL,
    isVoid BOOLEAN NOT NULL DEFAULT 0,
    entries JSON NOT NULL,
    UNIQUE (sessionId, versionNo)
);

CREATE TABLE IF NOT EXISTS training_corrections (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    routineId INT NOT NULL REFERENCES routines(id),
    athleteId INT NOT NULL REFERENCES users(id),
    sessionId INT NULL REFERENCES training_sessions(id),
    baseRevisionId INT NULL REFERENCES training_revisions(id),
    planVersionId INT NOT NULL REFERENCES program_versions(id),
    trainedAt DATETIME NOT NULL,
    requestedAt DATETIME NOT NULL,
    requestKey VARCHAR(64) NOT NULL UNIQUE,
    kind VARCHAR(12) NOT NULL,
    reason VARCHAR(300) NOT NULL,
    entries JSON NOT NULL,
    status VARCHAR(12) NOT NULL DEFAULT 'pending',
    resolvedAt DATETIME NULL,
    reviewedBy INT NULL REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS training_evaluations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    routineId INT NOT NULL REFERENCES routines(id),
    weekStart DATE NOT NULL,
    versionNo INT NOT NULL,
    authorId INT NOT NULL REFERENCES users(id),
    recordedAt DATETIME NOT NULL,
    fingerprint CHAR(64) NOT NULL,
    result JSON NOT NULL,
    UNIQUE (routineId, weekStart, versionNo)
);

CREATE INDEX idx_training_corrections_athlete_status ON training_corrections (athleteId, status);

CREATE TABLE IF NOT EXISTS training_approvals (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    evaluationId INT NOT NULL UNIQUE REFERENCES training_evaluations(id),
    planVersionId INT NOT NULL UNIQUE REFERENCES program_versions(id),
    authorId INT NOT NULL REFERENCES users(id),
    recordedAt DATETIME NOT NULL,
    note VARCHAR(300) NOT NULL
);

CREATE TABLE IF NOT EXISTS training_attention (
    evaluationId INT PRIMARY KEY REFERENCES training_evaluations(id),
    authorId INT NOT NULL REFERENCES users(id),
    reviewedAt DATETIME NOT NULL,
    note VARCHAR(300) NOT NULL
);
