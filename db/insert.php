<?php
$dbHost = '127.0.0.1';
$dbName = 'punto_venta';
$dbUser = 'root';
$dbPass = '';

$csvFile = __DIR__ . '/ejemplos.csv';
$generarVentas = false;

$minPrecio = 5.0;
$maxPrecio = 500.0;
$minStock = 0;
$maxStock = 200;
$maxProductosPorFila = 2;

function randomFloat($min, $max, $decimals = 2) {
    $scale = pow(10, $decimals);
    return mt_rand($min * $scale, $max * $scale) / $scale;
}

function randomBarcode() {
    $digits = '';
    for ($i = 0; $i < 12; $i++) $digits .= mt_rand(0,9);
    return $digits;
}

function normalizeName($s) {
    return trim(preg_replace('/\s+/', ' ', $s));
}

try {
    $dsn = "mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4";
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    if (!file_exists($csvFile)) {
        throw new Exception("CSV no encontrado en: $csvFile");
    }

    $categoriaCache = [];
    $proveedorCache = [];

    $selCategoria = $pdo->prepare("SELECT id_Categoria FROM CategoriaProducto WHERE nombre_categorio = :nombre LIMIT 1");
    $insCategoria = $pdo->prepare("INSERT INTO CategoriaProducto (nombre_categorio) VALUES (:nombre)");

    $selProveedor = $pdo->prepare("SELECT id_Proveedor FROM Proveedores WHERE Nombre_proveedor = :nombre LIMIT 1");
    $insProveedor = $pdo->prepare("INSERT INTO Proveedores (Nombre_proveedor, Imagen_url, contacto_proveedor) VALUES (:nombre, :img, :contacto)");

    $insProducto = $pdo->prepare("INSERT INTO Producto (nombre, Precio, stock, Codigo_de_barras, id_Categoria, id_Proveedor) VALUES (:nombre, :precio, :stock, :codigo, :idcat, :idprov)");

    $insVenta = $pdo->prepare("INSERT INTO Venta (Fecha, horaVenta, total, cambio, id_Usuario, cliente) VALUES (:fecha, :hora, :total, :cambio, :usuario, :cliente)");
    $insDetalle = $pdo->prepare("INSERT INTO DetalleVenta (id_venta, id_Producto, cantidad, PrecioUnitario, subtotal) VALUES (:idv, :idp, :cant, :pu, :sub)");

    $fh = fopen($csvFile, 'r');
    if ($fh === false) throw new Exception("No se pudo abrir CSV.");

    $createdProducts = 0;
    $productIds = [];
    while (($row = fgetcsv($fh)) !== false) {
        $rowNum++;
        if ($rowNum === 1) {
            $joined = strtolower(implode(',', $row));
            if (strpos($joined, 'producto') !== false || strpos($joined, 'proveedor') !== false || strpos($joined, 'categoria') !== false) {
                continue;
            }
        }

        $nombreProductoBase = isset($row[0]) ? normalizeName($row[0]) : '';
        $nombreProveedor = isset($row[1]) ? normalizeName($row[1]) : 'Proveedor Genérico';
        $nombreCategoria = isset($row[2]) ? normalizeName($row[2]) : 'General';

        if ($nombreProductoBase === '') continue;

        if (isset($categoriaCache[$nombreCategoria])) {
            $idCat = $categoriaCache[$nombreCategoria];
        } else {
            $selCategoria->execute([':nombre' => $nombreCategoria]);
            $r = $selCategoria->fetch();
            if ($r) {
                $idCat = $r['id_Categoria'];
            } else {
                $insCategoria->execute([':nombre' => $nombreCategoria]);
                $idCat = $pdo->lastInsertId();
            }
            $categoriaCache[$nombreCategoria] = $idCat;
        }

        if (isset($proveedorCache[$nombreProveedor])) {
            $idProv = $proveedorCache[$nombreProveedor];
        } else {
            $selProveedor->execute([':nombre' => $nombreProveedor]);
            $r = $selProveedor->fetch();
            if ($r) {
                $idProv = $r['id_Proveedor'];
            } else {
                $imgUrl = 'https://example.com/img/' . urlencode(str_replace(' ', '_', strtolower($nombreProveedor))) . '.jpg';
                $contact = 'contacto@' . preg_replace('/[^a-z0-9]/', '', strtolower($nombreProveedor)) . '.local';
                $insProveedor->execute([':nombre' => $nombreProveedor, ':img' => $imgUrl, ':contacto' => $contact]);
                $idProv = $pdo->lastInsertId();
            }
            $proveedorCache[$nombreProveedor] = $idProv;
        }

        $variaciones = mt_rand(1, $maxProductosPorFila);
        for ($v = 0; $v < $variaciones; $v++) {
            $sufijos = ['', ' - 250g', ' - 500g', ' - 1kg', ' - Pack x2', ' - Pack x3', ' - XL', ' - Sabor: Natural', ' - Sabor: Fresa'];
            $suf = $sufijos[array_rand($sufijos)];
            $nombreFinal = $nombreProductoBase . $suf;

            $precio = randomFloat($minPrecio, $maxPrecio, 2);
            $stock = randomFloat($minStock, $maxStock, 0);
            $codigo = randomBarcode();

            $insProducto->execute([
                ':nombre' => $nombreFinal,
                ':precio' => $precio,
                ':stock' => $stock,
                ':codigo' => $codigo,
                ':idcat' => $idCat,
                ':idprov' => $idProv
            ]);

            $idProd = $pdo->lastInsertId();
            $createdProducts++;
            $productIds[] = (int)$idProd;
        }
    }
    fclose($fh);

    $createdVentas = 0;
    if ($generarVentas && count($productIds) > 0) {
        $numVentas = min(200, max(10, intval(count($productIds) / 2))); // heurística
        for ($i = 0; $i < $numVentas; $i++) {
            $fecha = date('Y-m-d', strtotime('-' . mt_rand(0, 365) . ' days'));
            $hora = date('H:i:s', strtotime('+' . mt_rand(0, 86400) . ' seconds', strtotime('00:00')));
            $cliente = 'Cliente ' . mt_rand(1, 5000);
            $usuario = null;
            $totalVenta = 0.0;

            $insVenta->execute([
                ':fecha' => $fecha,
                ':hora' => $hora,
                ':total' => 0,
                ':cambio' => 0,
                ':usuario' => $usuario,
                ':cliente' => $cliente
            ]);
            $idVenta = $pdo->lastInsertId();

            $lineas = mt_rand(1, 5);
            $picked = [];
            for ($l = 0; $l < $lineas; $l++) {
                do {
                    $idx = array_rand($productIds);
                } while (in_array($idx, $picked));
                $picked[] = $idx;
                $idP = $productIds[$idx];

                $st = $pdo->prepare("SELECT Precio FROM Producto WHERE id_Producto = :id LIMIT 1");
                $st->execute([':id' => $idP]);
                $rowp = $st->fetch();
                $pu = $rowp ? floatval($rowp['Precio']) : randomFloat($minPrecio, $maxPrecio, 2);

                $cantidad = mt_rand(1, 5);
                $subtotal = $pu * $cantidad;
                $totalVenta += $subtotal;

                $insDetalle->execute([
                    ':idv' => $idVenta,
                    ':idp' => $idP,
                    ':cant' => $cantidad,
                    ':pu' => $pu,
                    ':sub' => $subtotal
                ]);

                // opcional: decrementar stock (no obligatorio)
                $upd = $pdo->prepare("UPDATE Producto SET stock = GREATEST(0, stock - :cant) WHERE id_Producto = :id");
                $upd->execute([':cant' => $cantidad, ':id' => $idP]);
            }

            // actualizar total de la venta
            $cambio = 0;
            $pdo->prepare("UPDATE Venta SET total = :total, cambio = :cambio WHERE id_Venta = :id")
                ->execute([':total' => $totalVenta, ':cambio' => $cambio, ':id' => $idVenta]);

            $createdVentas++;
        }
    }

    echo "Operación completada.\nProductos creados: $createdProducts\nVentas creadas: $createdVentas\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . PHP_EOL;
    exit(1);
}