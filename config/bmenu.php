<?
	// Точка бойынша бөлек мәзір (company.branch_menu = 1, 2026-12-05). Мысалы біріктірілген екі бренд: әр точканың өз тағамы мен бағасы.
	// product.branch_id / product_catalog.branch_id: NULL = барлық точка, N = тек сол точка.
	// Точка: оператордың company_staff.branch_id-і (бекітулі, ауыстырмайды); точкасы жоқ адам (иесі, директор) кассаның
	// үстінен таңдайды — ?mb=id, cookie pos_mb-да есте қалады. Жаңа тапсырыс сол точкамен сақталады.
	class bmenu {
		public static $on = false, $br = 0, $lock = false, $list = [];

		public static function load($company, $user_right, $user_id) {
			$company = (int)$company;
			$q = db::query("SHOW COLUMNS FROM company LIKE 'branch_menu'");
			if (!$q || !mysqli_num_rows($q)) return;
			$c = mysqli_fetch_assoc(db::query("select branch_menu from company where id = '$company'"));
			if (!$c || !(int)$c['branch_menu']) return;
			$q = db::query("select id, name from company_branch where company_id = '$company' order by number asc, id asc");
			while ($q && $r = mysqli_fetch_assoc($q)) self::$list[(int)$r['id']] = $r['name'];
			if (!self::$list) return;
			self::$on = true;
			$own = (int)@$user_right['branch_id'];
			if ($own && isset(self::$list[$own])) { self::$br = $own; self::$lock = true; return; }
			// ауыстыру: ?mb=id → cookie, ашық себеттер де сол точкаға ауысады
			if (isset($_GET['mb']) && isset(self::$list[(int)$_GET['mb']])) {
				$mb = (int)$_GET['mb'];
				setcookie('pos_mb', (string)$mb, time() + 3600 * 24 * 365, '/');
				$_COOKIE['pos_mb'] = $mb;
				if ($user_id) db::query("update retail_orders set branch_id = '$mb' where user_id = '".(int)$user_id."' and company_id = '$company' and paid = 0 and number is null");
				unset($_SESSION['catalog_id']);
			}
			$ck = (int)@$_COOKIE['pos_mb'];
			self::$br = isset(self::$list[$ck]) ? $ck : (int)key(self::$list);
		}
		// SQL сүзгі: " and (p.branch_id is null or p.branch_id = N)"
		public static function sql($a = '') {
			if (!self::$on) return '';
			return " and ({$a}branch_id is null or {$a}branch_id = '".(int)self::$br."')";
		}
	}
