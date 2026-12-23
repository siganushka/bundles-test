# 如何安装？

### 克隆项目

```bash
$ git clone https://github.com/siganushka/bundles-test.git
$ cd ./bundles-test
```

### 安装项目

```bash
$ composer install
```

### Git 钩子

安装或更新依赖时会自动启用钩子（`composer install` / `composer update`），此后每次 ``git commit`` 前都会执行 ``composer tools:run``，未通过则中止提交。

如果钩子未生效，手动执行一次：

```bash
$ git config --local core.hooksPath .githooks
```

> 仓库已自定义 ``core.hooksPath`` 时不会被覆盖，需手动改为 ``.githooks`` 才会启用本项目钩子

### 配置参数

```bash
$ composer dump-env {ENV} # ENV 为当前环境，可选为 dev, test, prod
```

> 打开 ``.env.local.php`` 文件修改项目所需参数，比如数据库信息

### 创建数据库

```bash
$ php bin/console doctrine:database:create          # 创建数据库
$ php bin/console doctrine:schema:update --force    # 创建表结构
$ php bin/console doctrine:fixtures:load            # 生成测试数据
```
