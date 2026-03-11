# Punto de Venta

## Desplegar : 
1. Instalar dependecias
~~~ BASH
    composer update
~~~

2. Crear .venv
Formato :
~~~ env
DB_HOST="localhost" # host db
DB_USER="root"      # usuario db
DB_PASS=""          # contraseña db
DB_NAME="punto_venta"       #nombre db
~~~

3. Creacion base de datos
Ejecutar en mysql ->
/db/base.sql

## Sobre el codigo
/db -> se encuentra la base de datos, 
un csv y un insert.php para poblar la db con datos de ejemplo rapidamente, 
(en produccion eliminar los archivos apra evitar errores)

/include -> se encuentran las funciones de php, esto no se debe de mostrar al usuario, es el motor principal 

/JS -> scripts para mostrar y hacer peticiones a php
Importante agregar a dashboard.php al final

/public
Vistas php para mostrar al usuario, son las pantallas
dentro del dashboard

/vendor -> carpeta de composer

composer.json -> dependencias del codigo php

index.php -> pagina de login

signup -> para crear usuarios

## API 
Para utilizr la api es necesario desactivar la seccion 
de login dentro de php, *NO HACERLO EN PRODUCCION*
(Agregar autenticacion de API)
Desactivar :
~~~ php
if (isset($_SESSION["usr_Id"])) {
    $nombre_usuario = $_SESSION["usr_Name"];
} else {
    $respuesta['mensaje'] = 'Error 403 Forbidden';
    echo json_encode($respuesta);
    exit();
}
~~~
## Productos bimbo
Categorías
INSERT INTO categoriaproducto (nombre_categorio) VALUES
('Pan Dulce'),
('Bimbo Panes y Bollería'),
('Secos y Molidos'),
('Wonder Pasteles'),
('Wonder Panes y Bollería'),
('Tortillas'),
('Tostadas - Totopos - Salsas'),
('Barras'),
('Oroweat'),
('Sanissimo'),
('Galletas Marinela'),
('Pasteles Marinela'),
('Bebidas Lácteas'),
('Pan Dulce (Tía Rosa)'),
('Galletas (Tía Rosa)'),
('Suandy'),
('Galletas Lara'),
('Gabi');

Productos
INSERT INTO producto 
(nombre, Precio, stock, Codigo_de_barras, id_categoria, id_Proveedor, estado) VALUES

-- ================= PAN DULCE =================
('Bimbuñuelos 6p 99g (Canela)',22,38,'7501000000001',1,1,1),
('Colchones 6p 130g',16,27,'7501000000002',1,1,1),
('Concha Vainilla 1p 60g',10,45,'7501000000003',1,1,1),
('Conchas 2p 120g',20,33,'7501000000004',1,1,1),
('Crossantines Choco 1p 32g',8,52,'7501000000005',1,1,1),
('Crossantines Choco 3p 96g',20,29,'7501000000006',1,1,1),
('Donas Azucaradas 6p 155g',22,31,'7501000000007',1,1,1),
('Doners 120g',25,24,'7501000000008',1,1,1),
('Donitas Espolvoreadas 52.5g',10,60,'7501000000009',1,1,1),
('Donitas Espolvoreadas 8p 140g',22,26,'7501000000010',1,1,1),
('Duo Nito 124g',28,18,'7501000000011',1,1,1),
('Hotkis Cajeta 1p 38g',8,47,'7501000000012',1,1,1),
('Little Bites Chispas 69g',15,34,'7501000000013',1,1,1),
('Madalenas 3p 93g',22,41,'7501000000014',1,1,1),
('Mantecadas Vainilla 2p 62.5g',12,36,'7501000000015',1,1,1),
('Mantecadas Chispas de Chocolate 190g',32,22,'7501000000016',1,1,1),
('Mantecadas Nuez 6p 184g Vainilla 6p 188g',32,19,'7501000000017',1,1,1),
('Mantechox Hershey’s 2p 80g',15,44,'7501000000018',1,1,1),
('Nito 1p 62g',17,53,'7501000000019',1,1,1),
('Panqué Mármol, Pasas y Nuez 280g',42,20,'7501000000020',1,1,1),
('Panquecitos Gota de Chocolate 2p 140g',22,28,'7501000000021',1,1,1),
('Rebanadas 55g',10,49,'7501000000022',1,1,1),
('Roles Canela 3p 180g',25,30,'7501000000023',1,1,1),
('Roles Glass 3p 205g',25,21,'7501000000024',1,1,1),
('Roles Canela 6p 365g',42,17,'7501000000025',1,1,1),

-- ================= BIMBO PANES Y BOLLERÍA =================
('Bimbollos 8p 450g',52,39,'7501000000026',2,1,1),
('Bimbollos Brioche 6p 465g',64,26,'7501000000027',2,1,1),
('Bimbollos Súper 6p 480g',54,33,'7501000000028',2,1,1),
('Bimbollos Parrilleros 6p 516g',56,23,'7501000000029',2,1,1),
('Bollos Súper 12p 960g',90,16,'7501000000030',2,1,1),
('Medias Noches 8p 340g',46,29,'7501000000031',2,1,1),
('Pan Artesano 567g',52,24,'7501000000032',2,1,1),
('Pan Blanco 300g (Barrilito)',25,42,'7501000000033',2,1,1),
('Pan Blanco Grande 620g',49,18,'7501000000034',2,1,1),
('Pan Cero Cero 610g',64,27,'7501000000035',2,1,1),
('Pan Integral 300g (Barrilito)',28,35,'7501000000036',2,1,1),
('Pan Integral Grande 620g',52,22,'7501000000037',2,1,1),
('Pan Linaza 610g',62,31,'7501000000038',2,1,1),
('Pan Multigrano Cero Cero 610g',64,20,'7501000000039',2,1,1),

-- ================= SECOS Y MOLIDOS =================
('Mini Pan Tostado Mantequilla 115g',25,34,'7501000000040',3,1,1),
('Molido Clásico 210g',28,26,'7501000000041',3,1,1),
('Molido Clásico 400g',40,19,'7501000000042',3,1,1),
('Molido Crujiente 175g',28,37,'7501000000043',3,1,1),
('Tostado Brioche 14p 210g',36,22,'7501000000044',3,1,1),
('Tostado Clásico 210g',34,29,'7501000000045',3,1,1),
('Tostado Doble Fibra 250g',36,18,'7501000000046',3,1,1),
('Tostado Integral 250g',36,24,'7501000000047',3,1,1),

-- ================= WONDER PASTELES =================
('Chocotorro 50 g / Dálmata 55g',15,41,'7501000000048',4,1,1),
('Mini Chocotorro 1p 24g',7,52,'7501000000049',4,1,1),
('Twinkies 3p Vainilla y Chocolate 114g',19,33,'7501000000050',4,1,1),

-- ================= WONDER PANES Y BOLLERÍA =================
('Hot Dogs 8p 340g',48,27,'7501000000051',5,1,1),
('Súper Bollos 8p 540g',65,21,'7501000000052',5,1,1),
('Súper Hot Dogs 8p 526g',58,23,'7501000000053',5,1,1),
('Wonder Integral 100% con Ajonjolí 567g',56,19,'7501000000054',5,1,1),
('Súper Pan Blanco con Ajonjolí 567g',54,28,'7501000000055',5,1,1),

-- ================= TORTILLAS =================
('Tortilla de Harina 15p 300g DH',18,46,'7501000000056',6,1,1),
('Tortillinas 15p 382.5g TR',25,35,'7501000000057',6,1,1),
('Tortillinas 22p 561g TR',38,24,'7501000000058',6,1,1),
('Tortillinas 30p 765g TR',50,17,'7501000000059',6,1,1),
('Tortillinas Parrilleras 10p 290g',30,29,'7501000000060',6,1,1),

-- ================= TOSTADAS - TOTOPOS - SALSAS =================
('Tostada Ondulada 30p 360g MR',37,22,'7501000000061',7,1,1),
('Tostada Plana 15p 175g MR',26,31,'7501000000062',7,1,1),
('Totopos Chilaquiles 280g MR',32,27,'7501000000063',7,1,1),
('Totopos Chilaquiles 500g MR',50,18,'7501000000064',7,1,1),
('Totopos 280g DH',30,34,'7501000000065',7,1,1),
('Salsa Mora, Chile de Árbol, Verde, Taquera 240g',20,40,'7501000000066',7,1,1),

-- ================= BARRAS =================
('Bran Frut Fresa / Piña 58g',12,55,'7501000000067',8,1,1),
('Bran Frut Granos Ancestrales 60g',12,48,'7501000000068',8,1,1),
('Bran Frut Cheesecake 58g',12,39,'7501000000069',8,1,1),
('Multigrano Linaza 32g',12,44,'7501000000070',8,1,1),
('Multigrano Nuez 34g',12,36,'7501000000071',8,1,1),
('Fruit Grain Salvafresa 67g',15,28,'7501000000072',8,1,1),
('Fruit Grain Strudel Manzana 1p 65g',12,42,'7501000000073',8,1,1),

-- ================= OROWEAT =================
('100% Integral 680g',80,16,'7501000000074',9,1,1),
('12 Granos 680g',80,14,'7501000000075',9,1,1),
('Mantequilla Buttermilk 680g',80,18,'7501000000076',9,1,1),
('Multigrano 680g',80,21,'7501000000077',9,1,1),
('Thins Multigrano 6p 255g',35,33,'7501000000078',9,1,1),

-- ================= SANISSIMO =================
('Galleta de Arroz y Quinoa 1p 12g',8,60,'7501000000079',10,1,1),
('Rosquitas Horneadas 20g',15,47,'7501000000080',10,1,1),
('Salmas 90g',22,38,'7501000000081',10,1,1),
('Flow Pack Salmas 8p 144g',31,25,'7501000000082',10,1,1),
('Tostada Clásica 216g',36,19,'7501000000083',10,1,1),
('Tostaditas Horneadas 20p 160g',27,23,'7501000000084',10,1,1),

-- ================= GALLETAS MARINELA =================
('Barritas Fresa, Moras y Piña 75g',16,42,'7501000000085',11,1,1),
('Barritas Two Pack 110g',20,31,'7501000000086',11,1,1),
('Bites Canelitas y Triki Trakes 80g',15,27,'7501000000087',11,1,1),
('Bombonete 55g',15,36,'7501000000088',11,1,1),
('Canelitas 120g +2p',22,24,'7501000000089',11,1,1),
('Galleta Gansito 43g y Pingüino 40g',10,58,'7501000000090',11,1,1),
('Galleta Pingüino 160g y Gansito 215g',34,19,'7501000000091',11,1,1),
('Fruti Sponch 8p 124g',24,22,'7501000000092',11,1,1),
('Lors 98g',18,29,'7501000000093',11,1,1),
('Mini Barritas Fresa 8p 98g',20,33,'7501000000094',11,1,1),
('Mini Rocco 10g',4,60,'7501000000095',11,1,1),
('Mobi 30g',8,47,'7501000000096',11,1,1),
('Plativolos 90g',18,25,'7501000000097',11,1,1),
('Polvorones 6p 148g +2p',22,21,'7501000000098',11,1,1),
('Príncipe 126g 12p (Chocolate, Avellana, Choc. Blanco, Limón)',22,30,'7501000000099',11,1,1),
('Rocco 44g',10,41,'7501000000100',11,1,1),
('Sponch 120g',22,28,'7501000000101',11,1,1),
('Suavicremas 100g (Chocolate, Fresa, Vainilla)',20,35,'7501000000102',11,1,1),
('Triki Trakes 85g',20,26,'7501000000103',11,1,1),
('Triki Trakes Bombon 10p 85g',20,18,'7501000000104',11,1,1),
('MaxiTubos (Principe, Triki Trakes, Canelitas, Sponch, Lors, 24.89)',32,17,'7501000000105',11,1,1),

-- ================= PASTELES MARINELA =================
('Choco Roles 25pct más 2p 100g',22,34,'7501000000106',12,1,1),
('Dona Gansito 1p 85g',15,45,'7501000000107',12,1,1),
('Dúo Mini Pay Piña 110g / Nuez 96g',25,20,'7501000000108',12,1,1),
('Dúo Napolitano 140g',25,23,'7501000000109',12,1,1),
('Gansito 50g',18,39,'7501000000110',12,1,1),
('Mini Choco Roles 28g',8,55,'7501000000111',12,1,1),
('Mini Gansito 24g',8,49,'7501000000112',12,1,1),
('Mini Pingüino 25g',8,53,'7501000000113',12,1,1),
('Pastelito Hershey’s 1p 40g',14,32,'7501000000114',12,1,1),
('Pastelito Bocadin 40g',8,44,'7501000000115',12,1,1),
('Pingüinos 2p 80g',22,37,'7501000000116',12,1,1),
('Pingüinos 3p 120g',28,21,'7501000000117',12,1,1),
('Pingüinos Hershey’s 2p 80g',22,24,'7501000000118',12,1,1),
('Rollo Fresa 75g',18,27,'7501000000119',12,1,1),
('Submarinos 105g (Chocolate, Fresa, Vainilla)',20,18,'7501000000120',12,1,1),

-- ================= BEBIDAS LÁCTEAS =================
('Leche Gansito 236ml',15,46,'7501000000121',13,1,1),
('Leche Nito 236ml',15,41,'7501000000122',13,1,1),

-- ================= PAN DULCE (Tía Rosa) =================
('Bigotes Cajeta y Chocolate 80g',16,34,'7501000000123',14,1,1),
('Bigotes Duo Chocolate 160g',28,22,'7501000000124',14,1,1),
('Conchas 2p 130g',22,27,'7501000000125',14,1,1),
('Cuernitos 2p 100g',20,31,'7501000000126',14,1,1),
('Divididas en Tiras Doraditas 127g',18,25,'7501000000127',14,1,1),
('Doraditas Nuez 127g',18,19,'7501000000128',14,1,1),
('Madalenas Cuadradas 44g',10,52,'7501000000129',14,1,1),
('Mantecadas Vainilla 3p 157g',26,21,'7501000000130',14,1,1),
('Mantecadas Vainilla 52.5g',10,44,'7501000000131',14,1,1),
('Mantecadas Chocolate 3p 143g',26,23,'7501000000132',14,1,1),
('Mantecadas Naranja 3p 165g',26,18,'7501000000133',14,1,1),
('Mini Divididas en Tiras Doraditas 58g',10,39,'7501000000134',14,1,1),
('Muffin Casero 130g',18,28,'7501000000135',14,1,1),
('Pachoncitos 2p 140g',22,24,'7501000000136',14,1,1),
('Panqué Casero 235g',35,17,'7501000000137',14,1,1),
('Semitas 1p 92g',14,46,'7501000000138',14,1,1),
('Semitas 2p 184g',25,33,'7501000000139',14,1,1),
('Julitas 40 g',6,60,'7501000000140',14,1,1),

-- ================= GALLETAS (Tía Rosa) =================
('Galleta con Avena, Arándano 66g',12,41,'7501000000141',15,1,1),
('Panera Polvoroncitos Caseros 20p 300g',2,58,'7501000000142',15,1,1),
('Pastitas Cuadradas 54g',12,36,'7501000000143',15,1,1),
('Polvoroncitos 6p 90g',18,27,'7501000000144',15,1,1),
('Tartinas 8p 133.3g (Fresa, Piña, Zarzamora)',20,24,'7501000000145',15,1,1),
('Mini Polvoroncitos 5p 50g',12,49,'7501000000146',15,1,1),

-- ================= SUANDY =================
('Pastisetas 90g',28,26,'7501000000147',16,1,1),
('Pastisetas Chocolate 125g',30,22,'7501000000148',16,1,1),
('Pastisetas Sin Azúcar 84g',30,18,'7501000000149',16,1,1),
('Tartaletas Cuadradas de Fresa',28,21,'7501000000150',16,1,1),

-- ================= GALLETAS LARA =================
('Animalitos Karamelo 200g',22,35,'7501000000151',17,1,1),
('Canapinas 80g',14,42,'7501000000152',17,1,1),
('Canapinas 140g',20,31,'7501000000153',17,1,1),
('Decanelas Rosquillas 185g',24,23,'7501000000154',17,1,1),
('Deliciosas Chocochispas y Vainilla 60g',10,47,'7501000000155',17,1,1),
('Deliciosas Chocochispas y Vainilla 130g',20,28,'7501000000156',17,1,1),
('Deliciosas Bombon 170g',30,19,'7501000000157',17,1,1),
('Deliciosas 230g (Betunadas, Chochitos, Chocochispas y Vainilla)',28,17,'7501000000158',17,1,1),
('Favoritas 100g Nuez y Vainilla',12,39,'7501000000159',17,1,1),
('Favoritas 155g Nuez y Vainilla',18,24,'7501000000160',17,1,1),
('Magnas 200g',25,21,'7501000000161',17,1,1),
('Marías 170g',18,33,'7501000000162',17,1,1),
('Saladas 175g',20,29,'7501000000163',17,1,1),

-- ================= GABI =================
('Besos de Nuez y Chocolate 1p 60g',10,44,'7501000000164',18,1,1),
('Besos de Nuez 1p 90g',14,26,'7501000000165',18,1,1),
('Mias de Arandano 12p 96g',16,22,'7501000000166',18,1,1),
('Orejitas de Mantequilla 71g',14,37,'7501000000167',18,1,1),
('Panera Orejita 22p 180g',30,18,'7501000000168',18,1,1),
('Surtido Fino Variedad 200g',38,16,'7501000000169',18,1,1),
('Surtido Fino Variedad 375g',62,12,'7501000000170',18,1,1),
('Qué Chox',12,55,'7501000000171',18,1,1);

![Diagrama](diagrama.png)

## Cosas por hacer : 
- [x] Agregar acciones (solo admin) de "editar" y "modificar" y quitarlas para user, ponerle iconos (Productos)
- [x] Confirmación para eliminar producto (productos)
- [x] Cambiar en la sección "Últimas Ventas" lo que dice "Venta Registrada" por la fecha en que se hizo la venta (Reportes General)
- [x] Agregar fotos
- [x] Agregar cerrar sesion
- [x] Cuidar lo responsivo o checarlo
