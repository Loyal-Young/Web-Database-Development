-- NKU观球台 | SQLite 3 | UTF-8
-- 在新建数据库中执行。应用首次连接时使用排他初始化锁及事务导入。
PRAGMA foreign_keys = ON;

CREATE TABLE project_team (
    id INTEGER PRIMARY KEY CHECK (id = 1),
    name TEXT NOT NULL,
    tagline TEXT NOT NULL,
    bio TEXT NOT NULL
);
CREATE TABLE members (
    id INTEGER PRIMARY KEY,
    team_id INTEGER NOT NULL REFERENCES project_team(id),
    display_name TEXT NOT NULL,
    role TEXT NOT NULL,
    bio TEXT NOT NULL,
    responsibility TEXT NOT NULL,
    workload INTEGER NOT NULL CHECK (workload BETWEEN 0 AND 100)
);
CREATE TABLE admin_users (
    id INTEGER PRIMARY KEY,
    username TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE source_records (
    id INTEGER PRIMARY KEY,
    title TEXT NOT NULL,
    url TEXT NOT NULL UNIQUE,
    retrieved_on TEXT NOT NULL
);
CREATE TABLE host_countries (
    id INTEGER PRIMARY KEY,
    code TEXT NOT NULL UNIQUE,
    name TEXT NOT NULL UNIQUE
);
CREATE TABLE venues (
    id INTEGER PRIMARY KEY,
    country_id INTEGER NOT NULL REFERENCES host_countries(id),
    name TEXT NOT NULL UNIQUE,
    city TEXT NOT NULL
);
CREATE TABLE stages (
    id INTEGER PRIMARY KEY,
    name TEXT NOT NULL UNIQUE
);
CREATE TABLE national_teams (
    id INTEGER PRIMARY KEY,
    code TEXT NOT NULL UNIQUE,
    name TEXT NOT NULL UNIQUE
);
-- 阵容数据由 data/squads.json 的可核验离线快照导入。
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
CREATE TABLE matches (
    number INTEGER PRIMARY KEY CHECK (number BETWEEN 1 AND 104),
    source_id INTEGER NOT NULL REFERENCES source_records(id),
    stage_id INTEGER NOT NULL REFERENCES stages(id),
    venue_id INTEGER NOT NULL REFERENCES venues(id),
    group_name TEXT,
    home_id INTEGER NOT NULL REFERENCES national_teams(id),
    away_id INTEGER NOT NULL REFERENCES national_teams(id),
    match_date TEXT NOT NULL,
    kickoff TEXT NOT NULL,
    home_score INTEGER NOT NULL CHECK(home_score >= 0),
    away_score INTEGER NOT NULL CHECK(away_score >= 0),
    home_penalties INTEGER CHECK(home_penalties >= 0),
    away_penalties INTEGER CHECK(away_penalties >= 0),
    CHECK(home_id <> away_id),
    CHECK((home_penalties IS NULL) = (away_penalties IS NULL))
);
CREATE INDEX matches_filter ON matches(stage_id,venue_id,match_date);
CREATE TABLE article_categories (
    id INTEGER PRIMARY KEY,
    name TEXT NOT NULL UNIQUE
);
CREATE TABLE articles (
    id INTEGER PRIMARY KEY,
    category_id INTEGER NOT NULL REFERENCES article_categories(id),
    author_id INTEGER REFERENCES admin_users(id),
    title TEXT NOT NULL,
    summary TEXT NOT NULL,
    body TEXT NOT NULL,
    status TEXT NOT NULL CHECK(status IN ('draft','published')),
    published_at TEXT,
    CHECK ((status='published') = (published_at IS NOT NULL))
);
CREATE INDEX articles_status ON articles(status,published_at);
CREATE TABLE guest_messages (
    id INTEGER PRIMARY KEY,
    nickname TEXT NOT NULL,
    body TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status TEXT NOT NULL DEFAULT 'pending' CHECK(status IN ('pending','approved','rejected'))
);
CREATE INDEX messages_status ON guest_messages(status,id);
CREATE TABLE audit_log (
    id INTEGER PRIMARY KEY,
    admin_id INTEGER NOT NULL REFERENCES admin_users(id),
    action TEXT NOT NULL,
    target_id INTEGER NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO project_team VALUES(1,'NKU观球台','从揭幕战到决赛，读懂这届世界杯','NKU观球台是互联网数据库开发课程的世界杯专题团队。我们把三国赛程、球场和赛果整理成可查询的赛事档案，并在这里展示团队分工、发布观察文章、收集读者留言。');
INSERT INTO members VALUES
(1,1,'王泽浩 · 2411865','组长','负责项目进度安排和前后端联调，搭好了数据库基础表结构、全站公共 PHP 入口与首页框架，并配好本地一键启动环境。','数据库表结构设计、全站 PHP 路由入口与公共模板、首页赛事轮播、本地一键启动脚本，以及《需求文档》和《部署文档》。',25),
(2,1,'张祎然 · 2412419','组员','负责 104 场比赛的筛选查询和 32 强淘汰赛对阵关系，编写了赛程检索与淘汰赛晋级推导的 PHP 后端代码，并做出可缩放淘汰赛图。','104 场赛程筛选与 32 强淘汰赛的 PHP 后端代码、可缩放淘汰赛对阵图和赛程检索页，以及《实现文档》。',25),
(3,1,'焦宇堃 · 2413633','组员','负责 48 支球队战绩统计、1248 人名册照片导入以及看台手记和球迷留言模块，编写了球队档案与社区互动的 PHP 后端代码和页面。','球队战绩、球员名册与手记留言的 PHP 后端代码、球队档案页、看台手记、球迷留言和卷轴团队页，以及《设计文档》。',25),
(4,1,'徐夏茗 · 2414025','组员','负责管理中心登录校验、手记编辑发布、留言审核防重与审计日志的 PHP 后端与界面，同时做了首页可旋转的 3D 地球，并整理使用手册和展示 PPT。','管理中心登录、内容管理与审核防重的 PHP 后端代码与后台页面、首页 3D 地球交互，以及《用户手册》和《项目展示 PPT》。',25);
INSERT INTO source_records VALUES (1,'FIFA 官方赛事数据 · 2026 年男足世界杯','https://api.fifa.com/api/v3/calendar/matches?idcompetition=17&idseason=285023&count=120','2026-11-05');
INSERT INTO article_categories VALUES(1,'赛事观察'),(2,'观赛指南'),(3,'团队手记');
INSERT INTO articles(id,category_id,title,summary,body,status,published_at) VALUES
(1,1,'从墨西哥城开始的 104 场比赛','揭幕战把镜头带回墨西哥城，决赛则落在纽约 / 新泽西。','6 月 11 日，墨西哥在揭幕战以 2 比 0 战胜南非。7 月 19 日，决赛在纽约 / 新泽西上演。两座场馆之间，是分布在三个主办国的一个完整赛事周期。

在赛程页选择比赛阶段或主办国，可以看到相应的比赛和分布图。所有日期和开球时间均按比赛场馆当地时间记录。','published','2026-08-01 09:00:00'),
(2,2,'如何阅读点球大战的比分','比赛比分与点球比分分开保存，查阅淘汰赛时可以分别核对。','比赛比分记录常规时间及可能发生的加时赛进球。点球决胜单独记录，不计入比赛比分。

在赛程页选择淘汰赛阶段，再输入球队名称，即可查看当地比赛日、场地和最终赛果。','published','2026-08-02 09:00:00'),
(3,3,'我们怎样整理这份赛事档案','从一条赛事记录出发，追溯球队、场馆、主办国和阶段。','NKU观球台保存 FIFA 官方赛程接口的离线快照。每场比赛保留唯一的比赛编号，引用双方球队、阶段、场馆以及来源记录。通过场馆可以定位主办国，再按筛选条件统计场次。

项目资料页提供团队课程材料；留言经审核后展示在公共留言板。','published','2026-08-03 09:00:00');

-- 来源 source_records.id=1；日期与时间取 LocalDate（场馆当地时间）。
INSERT INTO host_countries VALUES
(1,'CAN','加拿大'),
(2,'MEX','墨西哥'),
(3,'USA','美国');
INSERT INTO venues VALUES
(400017978,3,'洛杉矶体育场','洛杉矶'),
(400098290,3,'亚特兰大体育场','亚特兰大'),
(400216606,3,'西雅图体育场','西雅图'),
(400222084,2,'墨西哥城体育场','墨西哥城'),
(400238450,2,'蒙特雷体育场','蒙特雷'),
(400242032,1,'多伦多体育场','多伦多'),
(400248370,1,'温哥华 BC Place 体育场','温哥华'),
(400248622,3,'费城体育场','费城'),
(400248623,3,'波士顿体育场','波士顿'),
(400249385,3,'休斯敦体育场','休斯敦'),
(400252150,2,'瓜达拉哈拉体育场','瓜达拉哈拉'),
(400254717,3,'堪萨斯城体育场','堪萨斯城'),
(400257521,3,'旧金山湾区体育场','旧金山湾区'),
(400257525,3,'迈阿密体育场','迈阿密'),
(400257526,3,'达拉斯体育场','达拉斯'),
(400257536,3,'纽约 / 新泽西体育场','纽约 / 新泽西');
INSERT INTO stages VALUES
(1,'小组赛'),
(2,'三十二强赛'),
(3,'十六强赛'),
(4,'四分之一决赛'),
(5,'半决赛'),
(6,'季军赛'),
(7,'决赛');
INSERT INTO national_teams VALUES
(20014,'COD','刚果（金）'),
(43817,'IRN','伊朗'),
(43818,'IRQ','伊拉克'),
(43819,'JPN','日本'),
(43820,'JOR','约旦'),
(43822,'KOR','韩国'),
(43834,'QAT','卡塔尔'),
(43835,'KSA','沙特阿拉伯'),
(43843,'ALG','阿尔及利亚'),
(43850,'CPV','佛得角'),
(43854,'CIV','科特迪瓦'),
(43855,'EGY','埃及'),
(43860,'GHA','加纳'),
(43872,'MAR','摩洛哥'),
(43879,'SEN','塞内加尔'),
(43883,'RSA','南非'),
(43888,'TUN','突尼斯'),
(43899,'CAN','加拿大'),
(43908,'HAI','海地'),
(43911,'MEX','墨西哥'),
(43914,'PAN','巴拿马'),
(43921,'USA','美国'),
(43922,'ARG','阿根廷'),
(43924,'BRA','巴西'),
(43926,'COL','哥伦比亚'),
(43927,'ECU','厄瓜多尔'),
(43928,'PAR','巴拉圭'),
(43930,'URU','乌拉圭'),
(43934,'AUT','奥地利'),
(43935,'BEL','比利时'),
(43938,'CRO','克罗地亚'),
(43942,'ENG','英格兰'),
(43946,'FRA','法国'),
(43948,'GER','德国'),
(43960,'NED','荷兰'),
(43961,'NOR','挪威'),
(43963,'POR','葡萄牙'),
(43967,'SCO','苏格兰'),
(43969,'ESP','西班牙'),
(43970,'SWE','瑞典'),
(43971,'SUI','瑞士'),
(43972,'TUR','土耳其'),
(43976,'AUS','澳大利亚'),
(43978,'NZL','新西兰'),
(43995,'CZE','捷克'),
(44005,'UZB','乌兹别克斯坦'),
(44037,'BIH','波黑'),
(1895293,'CUW','库拉索');
INSERT INTO matches VALUES
(1,1,1,400222084,'A',43911,43883,'2026-06-11','13:00',2,0,NULL,NULL),
(2,1,1,400252150,'A',43822,43995,'2026-06-11','20:00',2,1,NULL,NULL),
(3,1,1,400242032,'B',43899,44037,'2026-06-12','15:00',1,1,NULL,NULL),
(4,1,1,400017978,'D',43921,43928,'2026-06-12','18:00',4,1,NULL,NULL),
(5,1,1,400248623,'C',43908,43967,'2026-06-13','21:00',0,1,NULL,NULL),
(6,1,1,400248370,'D',43976,43972,'2026-06-13','21:00',2,0,NULL,NULL),
(7,1,1,400257536,'C',43924,43872,'2026-06-13','18:00',1,1,NULL,NULL),
(8,1,1,400257521,'B',43834,43971,'2026-06-13','12:00',1,1,NULL,NULL),
(9,1,1,400248622,'E',43854,43927,'2026-06-14','19:00',1,0,NULL,NULL),
(10,1,1,400249385,'E',43948,1895293,'2026-06-14','12:00',7,1,NULL,NULL),
(11,1,1,400257526,'F',43960,43819,'2026-06-14','15:00',2,2,NULL,NULL),
(12,1,1,400238450,'F',43970,43888,'2026-06-14','20:00',5,1,NULL,NULL),
(13,1,1,400257525,'H',43835,43930,'2026-06-15','18:00',1,1,NULL,NULL),
(14,1,1,400098290,'H',43969,43850,'2026-06-15','12:00',0,0,NULL,NULL),
(15,1,1,400017978,'G',43817,43978,'2026-06-15','18:00',2,2,NULL,NULL),
(16,1,1,400216606,'G',43935,43855,'2026-06-15','12:00',1,1,NULL,NULL),
(17,1,1,400257536,'I',43946,43879,'2026-06-16','15:00',3,1,NULL,NULL),
(18,1,1,400248623,'I',43818,43961,'2026-06-16','18:00',1,4,NULL,NULL),
(19,1,1,400254717,'J',43922,43843,'2026-06-16','20:00',3,0,NULL,NULL),
(20,1,1,400257521,'J',43934,43820,'2026-06-16','21:00',3,1,NULL,NULL),
(21,1,1,400242032,'L',43860,43914,'2026-06-17','19:00',1,0,NULL,NULL),
(22,1,1,400257526,'L',43942,43938,'2026-06-17','15:00',4,2,NULL,NULL),
(23,1,1,400249385,'K',43963,20014,'2026-06-17','12:00',1,1,NULL,NULL),
(24,1,1,400222084,'K',44005,43926,'2026-06-17','20:00',1,3,NULL,NULL),
(25,1,1,400098290,'A',43995,43883,'2026-06-18','12:00',1,1,NULL,NULL),
(26,1,1,400017978,'B',43971,44037,'2026-06-18','12:00',4,1,NULL,NULL),
(27,1,1,400248370,'B',43899,43834,'2026-06-18','15:00',6,0,NULL,NULL),
(28,1,1,400252150,'A',43911,43822,'2026-06-18','19:00',1,0,NULL,NULL),
(29,1,1,400248622,'C',43924,43908,'2026-06-19','20:30',3,0,NULL,NULL),
(30,1,1,400248623,'C',43967,43872,'2026-06-19','18:00',0,1,NULL,NULL),
(31,1,1,400257521,'D',43972,43928,'2026-06-19','20:00',0,1,NULL,NULL),
(32,1,1,400216606,'D',43921,43976,'2026-06-19','12:00',2,0,NULL,NULL),
(33,1,1,400242032,'E',43948,43854,'2026-06-20','16:00',2,1,NULL,NULL),
(34,1,1,400254717,'E',43927,1895293,'2026-06-20','19:00',0,0,NULL,NULL),
(35,1,1,400249385,'F',43960,43970,'2026-06-20','12:00',5,1,NULL,NULL),
(36,1,1,400238450,'F',43888,43819,'2026-06-20','22:00',0,4,NULL,NULL),
(37,1,1,400257525,'H',43930,43850,'2026-06-21','18:00',2,2,NULL,NULL),
(38,1,1,400098290,'H',43969,43835,'2026-06-21','12:00',4,0,NULL,NULL),
(39,1,1,400017978,'G',43935,43817,'2026-06-21','12:00',0,0,NULL,NULL),
(40,1,1,400248370,'G',43978,43855,'2026-06-21','18:00',1,3,NULL,NULL),
(41,1,1,400257536,'I',43961,43879,'2026-06-22','20:00',3,2,NULL,NULL),
(42,1,1,400248622,'I',43946,43818,'2026-06-22','17:00',3,0,NULL,NULL),
(43,1,1,400257526,'J',43922,43934,'2026-06-22','12:00',2,0,NULL,NULL),
(44,1,1,400257521,'J',43820,43843,'2026-06-22','20:00',1,2,NULL,NULL),
(45,1,1,400248623,'L',43942,43860,'2026-06-23','16:00',0,0,NULL,NULL),
(46,1,1,400242032,'L',43914,43938,'2026-06-23','19:00',0,1,NULL,NULL),
(47,1,1,400249385,'K',43963,44005,'2026-06-23','12:00',5,0,NULL,NULL),
(48,1,1,400252150,'K',43926,20014,'2026-06-23','20:00',1,0,NULL,NULL),
(49,1,1,400257525,'C',43967,43924,'2026-06-24','18:00',0,3,NULL,NULL),
(50,1,1,400098290,'C',43872,43908,'2026-06-24','18:00',4,2,NULL,NULL),
(51,1,1,400248370,'B',43971,43899,'2026-06-24','12:00',2,1,NULL,NULL),
(52,1,1,400216606,'B',44037,43834,'2026-06-24','12:00',3,1,NULL,NULL),
(53,1,1,400222084,'A',43995,43911,'2026-06-24','19:00',0,3,NULL,NULL),
(54,1,1,400238450,'A',43883,43822,'2026-06-24','19:00',1,0,NULL,NULL),
(55,1,1,400248622,'E',1895293,43854,'2026-06-25','16:00',0,2,NULL,NULL),
(56,1,1,400257536,'E',43927,43948,'2026-06-25','16:00',2,1,NULL,NULL),
(57,1,1,400257526,'F',43819,43970,'2026-06-25','18:00',1,1,NULL,NULL),
(58,1,1,400254717,'F',43888,43960,'2026-06-25','18:00',1,3,NULL,NULL),
(59,1,1,400017978,'D',43972,43921,'2026-06-25','19:00',3,2,NULL,NULL),
(60,1,1,400257521,'D',43928,43976,'2026-06-25','19:00',0,0,NULL,NULL),
(61,1,1,400248623,'I',43961,43946,'2026-06-26','15:00',1,4,NULL,NULL),
(62,1,1,400242032,'I',43879,43818,'2026-06-26','15:00',5,0,NULL,NULL),
(63,1,1,400216606,'G',43855,43817,'2026-06-26','20:00',1,1,NULL,NULL),
(64,1,1,400248370,'G',43978,43935,'2026-06-26','20:00',1,5,NULL,NULL),
(65,1,1,400249385,'H',43850,43835,'2026-06-26','19:00',0,0,NULL,NULL),
(66,1,1,400252150,'H',43930,43969,'2026-06-26','18:00',0,1,NULL,NULL),
(67,1,1,400257536,'L',43914,43942,'2026-06-27','17:00',0,2,NULL,NULL),
(68,1,1,400248622,'L',43938,43860,'2026-06-27','17:00',2,1,NULL,NULL),
(69,1,1,400254717,'J',43843,43934,'2026-06-27','21:00',3,3,NULL,NULL),
(70,1,1,400257526,'J',43820,43922,'2026-06-27','21:00',1,3,NULL,NULL),
(71,1,1,400257525,'K',43926,43963,'2026-06-27','19:30',0,0,NULL,NULL),
(72,1,1,400098290,'K',20014,44005,'2026-06-27','19:30',3,1,NULL,NULL),
(73,1,2,400017978,NULL,43883,43899,'2026-06-28','12:00',0,1,NULL,NULL),
(74,1,2,400248623,NULL,43948,43928,'2026-06-29','16:30',1,1,3,4),
(75,1,2,400238450,NULL,43960,43872,'2026-06-29','19:00',1,1,2,3),
(76,1,2,400249385,NULL,43924,43819,'2026-06-29','12:00',2,1,NULL,NULL),
(77,1,2,400257536,NULL,43946,43970,'2026-06-30','17:00',3,0,NULL,NULL),
(78,1,2,400257526,NULL,43854,43961,'2026-06-30','12:00',1,2,NULL,NULL),
(79,1,2,400222084,NULL,43911,43927,'2026-06-30','20:00',2,0,NULL,NULL),
(80,1,2,400098290,NULL,43942,20014,'2026-07-01','12:00',2,1,NULL,NULL),
(81,1,2,400257521,NULL,43921,44037,'2026-07-01','17:00',2,0,NULL,NULL),
(82,1,2,400216606,NULL,43935,43879,'2026-07-01','13:00',3,2,NULL,NULL),
(83,1,2,400242032,NULL,43963,43938,'2026-07-02','19:00',2,1,NULL,NULL),
(84,1,2,400017978,NULL,43969,43934,'2026-07-02','12:00',3,0,NULL,NULL),
(85,1,2,400248370,NULL,43971,43843,'2026-07-02','20:00',2,0,NULL,NULL),
(86,1,2,400257525,NULL,43922,43850,'2026-07-03','18:00',3,2,NULL,NULL),
(87,1,2,400254717,NULL,43926,43860,'2026-07-03','20:30',1,0,NULL,NULL),
(88,1,2,400257526,NULL,43976,43855,'2026-07-03','13:00',1,1,2,4),
(89,1,3,400248622,NULL,43928,43946,'2026-07-04','17:00',0,1,NULL,NULL),
(90,1,3,400249385,NULL,43899,43872,'2026-07-04','12:00',0,3,NULL,NULL),
(91,1,3,400257536,NULL,43924,43961,'2026-07-05','16:00',1,2,NULL,NULL),
(92,1,3,400222084,NULL,43911,43942,'2026-07-05','19:00',2,3,NULL,NULL),
(93,1,3,400257526,NULL,43963,43969,'2026-07-06','14:00',0,1,NULL,NULL),
(94,1,3,400216606,NULL,43921,43935,'2026-07-06','17:00',1,4,NULL,NULL),
(95,1,3,400098290,NULL,43922,43855,'2026-07-07','12:00',3,2,NULL,NULL),
(96,1,3,400248370,NULL,43971,43926,'2026-07-07','13:00',0,0,4,3),
(97,1,4,400248623,NULL,43946,43872,'2026-07-09','16:00',2,0,NULL,NULL),
(98,1,4,400017978,NULL,43969,43935,'2026-07-10','12:00',2,1,NULL,NULL),
(99,1,4,400257525,NULL,43961,43942,'2026-07-11','17:00',1,2,NULL,NULL),
(100,1,4,400254717,NULL,43922,43971,'2026-07-11','20:00',3,1,NULL,NULL),
(101,1,5,400257526,NULL,43946,43969,'2026-07-14','14:00',0,2,NULL,NULL),
(102,1,5,400098290,NULL,43942,43922,'2026-07-15','15:00',1,2,NULL,NULL),
(103,1,6,400257525,NULL,43946,43942,'2026-07-18','17:00',4,6,NULL,NULL),
(104,1,7,400257536,NULL,43969,43922,'2026-07-19','15:00',1,0,NULL,NULL);

INSERT INTO guest_messages (id,nickname,body,created_at,status) VALUES
(1,'阿兹特克夜风','墨西哥城揭幕战南非反客为主太震撼了，世界版图点进南非就能把5场球一口气看完，设计很顺手。','2026-07-19 20:15:00','approved'),
(2,'斗牛士第十二人','西班牙 1-0 阿根廷夺冠实至名归，淘汰赛全景图把32强到纽约新泽西决赛一条线全展开，缩放查比分很清楚。','2026-07-20 09:42:00','approved'),
(3,'温哥华看台票友','48支球队第一次扩容就这么好查，点开26人大名单还能看球员高清定妆照和累积进球曲线。','2026-07-20 14:18:00','approved'),
(4,'纽约雨夜守望者','期待管理中心继续开放更多看台手记，顺便问下2030年摩洛哥西班牙葡萄牙赛程之后会收进来吗？','2026-07-21 11:05:00','pending');

PRAGMA user_version = 2;
