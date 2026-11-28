-- 更新已有站点的队名和站点发布文字；记录 ID、留言、账号与赛事数据保留。
UPDATE project_team
SET name = replace(name, '北美看台', 'NKU观球台'),
    tagline = replace(tagline, '北美看台', 'NKU观球台'),
    bio = replace(bio, '北美看台', 'NKU观球台')
WHERE id = 1 AND (instr(name, '北美看台') OR instr(tagline, '北美看台') OR instr(bio, '北美看台'));

UPDATE articles
SET title = replace(title, '北美看台', 'NKU观球台'),
    summary = replace(summary, '北美看台', 'NKU观球台'),
    body = replace(body, '北美看台', 'NKU观球台')
WHERE instr(title, '北美看台') OR instr(summary, '北美看台') OR instr(body, '北美看台');
