-- NKU观球台 · 球队资料与阵容快照；在现有数据库的事务内执行。
CREATE TABLE team_profiles (
    team_id INTEGER PRIMARY KEY REFERENCES national_teams(id) ON DELETE CASCADE,
    coach TEXT,
    confederation TEXT,
    description TEXT NOT NULL DEFAULT '',
    status TEXT NOT NULL,
    source_title TEXT,
    source_url TEXT,
    retrieved_at TEXT
);
CREATE TABLE squad_players (
    team_id INTEGER NOT NULL REFERENCES team_profiles(team_id) ON DELETE CASCADE,
    ordinal INTEGER NOT NULL CHECK(ordinal > 0),
    shirt_number INTEGER CHECK(shirt_number BETWEEN 1 AND 99),
    name TEXT NOT NULL,
    position TEXT NOT NULL CHECK(position IN ('GK','DF','MF','FW','UNK')),
    club TEXT,
    PRIMARY KEY(team_id,ordinal),
    UNIQUE(team_id,shirt_number)
);
CREATE TABLE dataset_versions (
    name TEXT PRIMARY KEY,
    checksum TEXT NOT NULL
);
PRAGMA user_version = 2;
