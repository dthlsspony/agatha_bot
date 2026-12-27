import re, hmac, hashlib, urllib.parse

token = open('/tmp/agatha-token.txt').read().strip()
raw = 'query_id=AAHhF48aAAAAAOEXjxqtGn8z&user=%7B%22id%22%3A445585377%2C%22first_name%22%3A%22Alex%22%2C%22last_name%22%3A%22S%22%2C%22username%22%3A%22dthlsspony%22%2C%22language_code%22%3A%22ru%22%2C%22allows_write_to_pm%22%3Atrue%2C%22photo_url%22%3A%22https%3A%5C%2F%5C%2Ft.me%5C%2Fi%5C%2Fuserpic%5C%2F320%5C%2FCIsoeXILqsdI8uGheVKafc2Q6NuuvF_VyfDqJuxib-o.svg%22%7D&auth_date=1798404955&signature=xl-INys4dx1JI5qHD6jOPzds2RNJjiXXGtpVB1Z8TmAojuX_Xhn3ABpurP-mI4Gf_3u34ACnNhUu5kxf-h22Dg&hash=160f15dff65090c5f2e82ee4266393132d4a98d6ac0acc8bcbdcdfd1c9e31ef4'
target = '160f15dff65090c5f2e82ee4266393132d4a98d6ac0acc8bcbdcdfd1c9e31ef4'

pairs = [kv.split('=', 1) for kv in raw.split('&') if '=' in kv]

def mac(key, msg): return hmac.new(key, msg.encode('utf-8'), hashlib.sha256).hexdigest()

secret_std = hmac.new(b'WebAppData', token.encode(), hashlib.sha256).digest()
secret_inv = hmac.new(token.encode(), b'WebAppData', hashlib.sha256).digest()

found = []
count = 0
for jn, j in [('nl', '\n'), ('amp', '&'), ('crlf', '\r\n')]:
    for en2, ex in [('no-hash-no-sig', ('hash', 'signature')), ('no-hash', ('hash',)), ('all', ())]:
        for on, rev in [('sorted', False), ('received', True)]:
            for en, enc_flag in [('dec', False), ('enc', True)]:
                items = pairs if rev else sorted(pairs)
                fields = []
                for k, v in items:
                    if k in ex:
                        continue
                    fields.append(k + '=' + (urllib.parse.quote(v, safe='') if enc_flag else v))
                if not fields:
                    continue
                dcs = j.join(fields)
                for sn, s in [('std', secret_std), ('inv', secret_inv), ('rawkey', token.encode())]:
                    hh = mac(s, dcs)
                    count += 1
                    if hh == target:
                        found.append((jn, en2, on, en, sn))
                        print('MATCH:', jn, en2, on, en, sn)

print('Проверено комбинаций:', count)
if found:
    print('НАЙДЕНЫ:', found)
else:
    print('СОВПАДЕНИЙ НЕТ')
