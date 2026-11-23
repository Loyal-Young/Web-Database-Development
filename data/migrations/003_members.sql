-- 只在整组记录仍与旧版初始值完全相同时，按原编号更新分工并补入第四位成员。
WITH legacy(id, team_id, display_name, role, bio, responsibility, workload) AS (
    VALUES
        (1,1,'项目统筹','组长','负责梳理课程验收项，组织部署、联调和现场演示。','团队主页、成员资料与作业下载；需求文档、部署文档和项目展示。',34),
        (2,1,'赛事数据','组员','负责将 FIFA 赛事资料整理为可检索的关系数据。','赛程查询、数据库设计和图表统计；设计文档与数据核验。',33),
        (3,1,'社区运营','组员','负责站内信息发布、留言审核和后台交互。','资讯、留言与管理操作；实现文档、用户手册与流程演示。',33)
), roster(id, team_id, display_name, role, bio, responsibility, workload) AS (
    VALUES
        (1,1,'王泽浩 · 2411865','组长','负责项目进度安排和前后端联调，搭好了数据库基础表结构、全站公共 PHP 入口与首页框架，并配好本地一键启动环境。','数据库表结构设计、全站 PHP 路由入口与公共模板、首页赛事轮播、本地一键启动脚本，以及《需求文档》和《部署文档》。',25),
        (2,1,'张祎然 · 2412419','组员','负责 104 场比赛的筛选查询和 32 强淘汰赛对阵关系，编写了赛程检索与淘汰赛晋级推导的 PHP 后端代码，并做出可缩放淘汰赛图。','104 场赛程筛选与 32 强淘汰赛的 PHP 后端代码、可缩放淘汰赛对阵图和赛程检索页，以及《实现文档》。',25),
        (3,1,'焦宇堃 · 2413633','组员','负责 48 支球队战绩统计、1248 人名册照片导入以及看台手记和球迷留言模块，编写了球队档案与社区互动的 PHP 后端代码和页面。','球队战绩、球员名册与手记留言的 PHP 后端代码、球队档案页、看台手记、球迷留言和卷轴团队页，以及《设计文档》。',25),
        (4,1,'徐夏茗 · 2414025','组员','负责管理中心登录校验、手记编辑发布、留言审核防重与审计日志的 PHP 后端与界面，同时做了首页可旋转的 3D 地球，并整理使用手册和展示 PPT。','管理中心登录、内容管理与审核防重的 PHP 后端代码与后台页面、首页 3D 地球交互，以及《用户手册》和《项目展示 PPT》。',25)
)
INSERT INTO members (id, team_id, display_name, role, bio, responsibility, workload)
SELECT * FROM roster
WHERE (SELECT COUNT(*) FROM members) = (SELECT COUNT(*) FROM legacy)
  AND NOT EXISTS (
      SELECT id, team_id, display_name, role, bio, responsibility, workload FROM members
      EXCEPT SELECT * FROM legacy
  )
ON CONFLICT(id) DO UPDATE SET
    display_name = excluded.display_name,
    role = excluded.role,
    bio = excluded.bio,
    responsibility = excluded.responsibility,
    workload = excluded.workload;
