.PHONY: orm-annotate

orm-annotate:
	docker exec -w /opt/www dev_php php ./bitrix/bitrix.php orm:annotate -c -m ispitsyn.products local/modules/ispitsyn.products/meta/orm.php
