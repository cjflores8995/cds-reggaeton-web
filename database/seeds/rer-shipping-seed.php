<?php
// Internal one-time import of the approved, irreversibly redacted evidence set.
// No HTTP input is accepted. The source images are stored under /database (blocked by web-server rules).
require_once __DIR__ . '/../../shipping-evidence-helper.php';
function rerShippingSeedOriginal($db){
    $seed = 'rer_shipping_20261212_v1';
    $lock = ''; 
    $locked = false;
    $transaction = false;
    try {
        $database = $db->query('SELECT DATABASE()');
        if (!$database) return false;
        $lock = 'rer_shipping_seed_v1_' . substr(hash('sha256', (string)$database->fetch_row()[0]), 0, 24);
        // Fast path: once applied, never re-create deleted/hidden evidence.
        try {
            $st = $db->prepare('SELECT 1 FROM rer_shipping_seed_history WHERE seed_key=?');
            $st->bind_param('s', $seed); $st->execute(); $st->store_result();
            $done = $st->num_rows > 0; $st->close();
            if ($done) return true;
        } catch (Throwable $ignored) { /* first installation */ }
        $st = $db->prepare('SELECT GET_LOCK(?, 5)');
        $st->bind_param('s', $lock); $st->execute(); $st->bind_result($got); $st->fetch(); $st->close();
        if ((int)$got !== 1) return false;
        $locked = true;
        if (!rerShippingReady($db)) throw new RuntimeException('Evidence schema unavailable');
        if (!$db->query('CREATE TABLE IF NOT EXISTS rer_shipping_seed_history (seed_key VARCHAR(80) PRIMARY KEY, applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4')) throw new RuntimeException('Seed schema unavailable');
        // Multiple screenshots of the same guide are grouped; dates are left blank if unclear.
        $cases = [
            ['Quito','2026-05-19','received','Dando Cocotazos. El comprador confirmó la recepción el 21 de mayo.',[2197]],
            ['Cuenca','2026-12-11','documented','CDs de Ivy Queen y La Misión 4.',[2222]],
            ['Cuenca','2026-11-23','documented','Comprobante compartido al comprador.',[2217]],
            ['Quito',null,'documented','Tres CDs de Calle 13.',[2235]],
            ['Quito',null,'documented','Guía compartida al comprador.',[2233]],
            ['Portoviejo',null,'documented','El comprador expresó intención de comprar nuevamente.',[2231]],
            ['Portoviejo',null,'documented','Eddie Dee – El Terrorista de la Lírica.',[2229]],
            ['Cuenca',null,'documented','Guía de envío compartida al comprador.',[2219]],
            ['Tulcán','2026-08-08','documented','Comprobante de envío compartido en dos conversaciones.',[2192,2195]],
            ['Cuenca','2026-07-29','documented','Comprobante y aviso de Servientrega.',[2193]],
            ['Tulcán','2026-04-30','documented','Envío de varios CDs de colección.',[2196,2199]],
            ['Tulcán','2026-04-16','documented','Guía de envío de CDs.',[2191]],
            ['Tulcán','2026-03-12','documented','Comprobante de envío y comunicación con comprador.',[2189,2190]],
            ['Tulcán','2025-12-13','documented','Comprobante de envío y coordinación.',[2187,2188]],
            ['Quito',null,'coordinated','Entrega coordinada con una persona designada por el comprador.',[2224]],
        ];
        $hashes = [
            2187 => '33236af3c728d29f276d95b6319a9a27e864971e67a054988ad27773102ee09f',
            2188 => 'afde022d82fa22e4728ef7982df02c9aebfa1946daff01a5cf9e046e5c42646e',
            2189 => '8e410ff62001b180dc20c32e733e3c43cea1a0672d2202e543eb028348d2be5c',
            2190 => 'acb8d30a84f98a74fb4a9b315ec4db3982a69e1a162a76796cfb38e8be19691c',
            2191 => 'fa3a4cdd24d9d5d62db800a4641875497b46a9ff27c33ade7eb8ebad0cb74341',
            2192 => '530fa601357b2fce49be8a42d06d5704ecbf09ba7b89ebdcb6e6f607a6875b6e',
            2193 => '9e45e9b7ad198175997c08282e625249482763118545d93aec2b88b2f695a9b9',
            2195 => '1a0ff62cdc96f4dfe77d59d4af47014765c4e22200d63d317cda38e14e03f624',
            2196 => '58dda0b183a0ef04f6550b4778726f346a44209f8e3a96f7551c520fdacbe1d3',
            2197 => 'd7f1565152278116457914cb863d70b7116eedf35be518e1b55970feca2312eb',
            2199 => '5738a5b28fe86af4714e23f74bee0622e3dc8d18a344c43bf67110dfccd349d0',
            2217 => 'dbfdce8f096eaebb5aa55528f27837c3a54bd661d64baa8356757f1929861616',
            2219 => '2d2c32e583feab0a84299b347d45e5c2fa4e91501d6c905907432673f84846c9',
            2222 => 'd0dfb945191a19456437914b9092d1c2753ed7fad8ffa1b7d6c44ef4d6d96a08',
            2224 => 'de45bfb9477ee9aa7e2bafaf2a1ea06d994ef72a1860f2bb03d0710f60d1d1be',
            2229 => 'b70e3706044ae81b79267c9292763b9b9752df7ae40c47925452ff1ef00efd08',
            2231 => '7fc09bbb22b546c9a819849d2240204411281b65b8162c41c3abf87150091506',
            2233 => 'deda9ca1f03aaea25ff24f796019eca16ecef0f8bc5df0eb4d5e79a5ee2cbbb7',
            2235 => '80344608e76e38fdeafe5a857247b90ad1e32721eddc62089d76d65d1e80a2f2',
        ];
        $db->begin_transaction(); $transaction = true;
        $st = $db->prepare('SELECT 1 FROM rer_shipping_seed_history WHERE seed_key=? FOR UPDATE');
        $st->bind_param('s', $seed); $st->execute(); $st->store_result(); $done = $st->num_rows > 0; $st->close();
        if ($done) { $db->commit(); $transaction = false; return true; }
        $ev = $db->prepare('INSERT INTO rer_shipping_evidence (city,carrier,shipping_date,status,description,is_published,is_featured,display_order) VALUES (?,?,?,?,?,1,0,?)');
        $img = $db->prepare('INSERT INTO rer_shipping_image (evidence_id,image_data,thumbnail_data,display_order) VALUES (?,?,?,?)');
        $order = 0; $seen = [];
        foreach ($cases as [$city,$date,$status,$desc,$ids]) {
            $carrier = $status === 'coordinated' ? 'Entrega directa o coordinada' : 'Servientrega';
            $order += 10;
            $ev->bind_param('sssssi', $city,$carrier,$date,$status,$desc,$order);
            if (!$ev->execute()) throw new RuntimeException('Evidence insert failed');
            $eid = $db->insert_id; $pos = 0;
            foreach ($ids as $id) {
                $path = __DIR__ . '/shipping-evidence/Envio_' . $id . '.jpg';
                $full = @file_get_contents($path);
                if (!$full || strlen($full) > 2500000 || isset($seen[$id]) || !isset($hashes[$id]) || !hash_equals($hashes[$id],hash('sha256',$full))) throw new RuntimeException('Seed image integrity failure');
                $info = @getimagesizefromstring($full);
                if (!$info || $info[2] !== IMAGETYPE_JPEG) throw new RuntimeException('Invalid seed image');
                $thumb = $full;
                if (function_exists('imagecreatefromstring')) {
                    $source = @imagecreatefromstring($full);
                    if ($source) {
                        try { $thumb = rerShippingEncode($source,650,82); }
                        finally { imagedestroy($source); }
                    }
                }
                $pos++; $img->bind_param('issi',$eid,$full,$thumb,$pos);
                if (!$img->execute()) throw new RuntimeException('Image insert failed');
                $seen[$id] = true;
            }
        }
        if (count($seen) !== count($hashes) || count($seen) !== 19) throw new RuntimeException('Incomplete seed');
        $ev->close(); $img->close();
        $st = $db->prepare('INSERT INTO rer_shipping_seed_history (seed_key) VALUES (?)');
        $st->bind_param('s',$seed);
        if (!$st->execute()) throw new RuntimeException('Seed marker insert failed');
        $st->close();
        if (!$db->commit()) throw new RuntimeException('Seed commit failed');
        $transaction = false;
        return true;
    } catch (Throwable $e) {
        if ($transaction) $db->rollback();
        error_log('Shipping evidence initial import failed: ' . $e->getMessage());
        return false;
    } finally {
        if ($locked) {
            try { $st = $db->prepare('SELECT RELEASE_LOCK(?)'); $st->bind_param('s',$lock); $st->execute(); $st->close(); }
            catch (Throwable $ignored) { /* connection releases lock on close */ }
        }
    }
}

// Apply the owner-confirmed city correction once, including existing installations.
// Never recreate deleted evidence or overwrite a later nonempty city assignment.
function rerShippingSeedInitial($db){
    if (!rerShippingSeedOriginal($db)) return false;
    $key = 'rer_shipping_20261213_quito_2224_v1';
    $hash = 'de45bfb9477ee9aa7e2bafaf2a1ea06d994ef72a1860f2bb03d0710f60d1d1be';
    $transaction = false;
    try {
        $st = $db->prepare('SELECT 1 FROM rer_shipping_seed_history WHERE seed_key=?');
        if (!$st || !$st->bind_param('s',$key) || !$st->execute() || !$st->store_result()) throw new RuntimeException('Correction history unavailable');
        $done = $st->num_rows > 0;
        $st->close();
        if ($done) return true;
        if (!$db->begin_transaction()) throw new RuntimeException('Correction transaction unavailable');
        $transaction = true;
        // Claim the correction inside the same transaction as the update.
        // A concurrent request waits on the unique seed key and then does nothing.
        $st = $db->prepare('INSERT INTO rer_shipping_seed_history (seed_key) VALUES (?) ON DUPLICATE KEY UPDATE seed_key=seed_key');
        if (!$st || !$st->bind_param('s',$key) || !$st->execute()) throw new RuntimeException('Correction marker unavailable');
        $claimed = $st->affected_rows === 1;
        $st->close();
        if ($claimed) {
            $st = $db->prepare("SELECT DISTINCT e.id FROM rer_shipping_evidence e JOIN rer_shipping_image i ON i.evidence_id=e.id WHERE e.status='coordinated' AND e.carrier='Entrega directa o coordinada' AND SHA2(i.image_data,256)=? FOR UPDATE");
            if (!$st || !$st->bind_param('s',$hash) || !$st->execute() || !$st->store_result()) throw new RuntimeException('Correction target lookup failed');
            if ($st->num_rows > 1) throw new RuntimeException('Ambiguous correction target');
            $id = null;
            if ($st->num_rows === 1) {
                $st->bind_result($id);
                if (!$st->fetch()) throw new RuntimeException('Correction target read failed');
            }
            $st->close();
            if ($id !== null) {
                $st = $db->prepare("UPDATE rer_shipping_evidence SET city='Quito' WHERE id=? AND TRIM(city)=''");
                if (!$st || !$st->bind_param('i',$id) || !$st->execute()) throw new RuntimeException('Quito correction failed');
                $st->close();
            }
        }
        if (!$db->commit()) throw new RuntimeException('Correction commit failed');
        $transaction = false;
        return true;
    } catch (Throwable $e) {
        if ($transaction) $db->rollback();
        error_log('Shipping evidence Quito correction failed: '.$e->getMessage());
        return false;
    }
}
