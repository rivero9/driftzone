-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 24-08-2025 a las 22:22:14
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `driftzone`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `categorias`
--

CREATE TABLE `categorias` (
  `id` int(11) NOT NULL,
  `nombre` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

--
-- Volcado de datos para la tabla `categorias`
--

INSERT INTO `categorias` (`id`, `nombre`) VALUES
(2, 'Aerodinámica'),
(5, 'Interior'),
(3, 'Motor'),
(4, 'Ruedas'),
(9, 'Suspensión'),
(1, 'Volantes');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `clientes`
--

CREATE TABLE `clientes` (
  `id` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `nombres` varchar(100) NOT NULL,
  `apellidos` varchar(100) NOT NULL,
  `telefono` varchar(100) NOT NULL,
  `ci` varchar(20) NOT NULL,
  `fecha_creacion` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

--
-- Volcado de datos para la tabla `clientes`
--

INSERT INTO `clientes` (`id`, `id_usuario`, `nombres`, `apellidos`, `telefono`, `ci`, `fecha_creacion`) VALUES
(4, 3, 'José', 'Rivero', '04129219793', 'V12345679', '2025-08-01 23:53:50'),
(9, 8, 'Ayrton', 'Senna', '04140000000', 'V12345678', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `compra`
--

CREATE TABLE `compra` (
  `id` int(11) NOT NULL,
  `id_transaccion` varchar(250) NOT NULL,
  `fecha` datetime NOT NULL,
  `status` varchar(20) NOT NULL,
  `email` varchar(100) NOT NULL,
  `total` decimal(10,2) NOT NULL,
  `promocion_id` int(11) DEFAULT NULL,
  `medio_de_pago` varchar(100) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `estado_pedido` varchar(50) NOT NULL DEFAULT 'Pendiente',
  `mrw_sucursal_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

--
-- Volcado de datos para la tabla `compra`
--

INSERT INTO `compra` (`id`, `id_transaccion`, `fecha`, `status`, `email`, `total`, `promocion_id`, `medio_de_pago`, `id_usuario`, `estado_pedido`, `mrw_sucursal_id`) VALUES
(5, '0N1791081K233015U', '2025-08-24 14:23:35', 'COMPLETED', 'senna@gmail.com', 805.00, 3, 'paypal', 8, 'Pendiente', 8),
(6, '72M7390850226674A', '2025-08-24 14:45:06', 'COMPLETED', 'senna@gmail.com', 220.00, NULL, 'paypal', 8, 'Pendiente', 21),
(9, '5HH75834UP152660R', '2025-08-24 15:05:11', 'COMPLETED', 'senna@gmail.com', 180.00, NULL, 'paypal', 8, 'Pendiente', 8);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalle_compra`
--

CREATE TABLE `detalle_compra` (
  `id` int(11) NOT NULL,
  `nombre` varchar(200) NOT NULL,
  `precio` decimal(10,2) NOT NULL,
  `cantidad` int(11) NOT NULL,
  `id_compra` int(11) NOT NULL,
  `id_producto` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

--
-- Volcado de datos para la tabla `detalle_compra`
--

INSERT INTO `detalle_compra` (`id`, `nombre`, `precio`, `cantidad`, `id_compra`, `id_producto`) VALUES
(1, 'Volante Clásico de Madera', 250.00, 2, 5, 6),
(2, 'Faldones Laterales de Fibra de Carbono', 160.00, 2, 5, 13),
(3, 'Kit de Suspensión Ajustable', 180.00, 1, 5, 55),
(4, 'Pomo de Palanca de Cambios JDM', 35.00, 3, 5, 43),
(5, 'Intercooler de Competición', 220.00, 1, 6, 25),
(6, 'Difusor Trasero de Fibra de Carbono', 180.00, 1, 9, 12);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `mrw_sucursales`
--

CREATE TABLE `mrw_sucursales` (
  `id` int(11) NOT NULL,
  `codigo_sucursal` varchar(10) NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `direccion` text NOT NULL,
  `ciudad` varchar(100) NOT NULL,
  `estado` varchar(100) NOT NULL,
  `telefono` varchar(50) DEFAULT NULL,
  `activa` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

--
-- Volcado de datos para la tabla `mrw_sucursales`
--

INSERT INTO `mrw_sucursales` (`id`, `codigo_sucursal`, `nombre`, `direccion`, `ciudad`, `estado`, `telefono`, `activa`) VALUES
(1, '03000', 'BARCELONA', 'AV. 5 DE JULIO, ENTRE CALLES 9 Y 10, C.C. PLAZA 5 DE JULIO, LOCAL Nº 1', 'Barcelona', 'Anzoátegui', NULL, 1),
(2, '03010', 'ANACO', 'CALLE ANZOÁTEGUI CRUCE CON CALLE MIRANDA, C.C. CENTRO EMPRESARIAL ANACO', 'Anaco', 'Anzoátegui', NULL, 1),
(4, '03040', 'PUERTO LA CRUZ', 'AV. 5 DE JULIO, EDIF. MRW, LOCALES 1-2, SECTOR EL PUEBLO', 'Puerto La Cruz', 'Anzoátegui', NULL, 1),
(5, '03120', 'LECHERIA', 'AV. PRINCIPAL, C.C. PLAZA MAYOR, PB LOCAL L-23', 'Lechería', 'Anzoátegui', NULL, 1),
(6, '03130', 'EL TIGRE', 'AV. FRANCISCO DE MIRANDA, C.C. CASAMAYOR, PB LOCAL 1', 'El Tigre', 'Anzoátegui', '', 1),
(7, '05010', 'MARACAY ZONA IND', 'CALLE 2, ENTRE CALLE 1 Y 3, ZONA INDUSTRIAL SAN VICENTE, GALPÓN MRW', 'Maracay', 'Aragua', NULL, 1),
(8, '05030', 'LA VICTORIA', 'CALLE 5 DE JULIO, C.C. PALMA CENTER, LOCAL 3, FRENTE A LA PLAZA RIBAS', 'La Victoria', 'Aragua', '', 1),
(9, '05040', 'MARACAY 5 DE JULIO', 'AV. 5 DE JULIO, ENTRE CALLE 10 Y 11, C.C. LAS AMÉRICAS, LOCAL 1', 'Maracay', 'Aragua', NULL, 1),
(10, '05060', 'TURMERO', 'CALLE MARIÑO C/C PEÑALVER, C.C. MARIÑO PLAZA, LOCAL 02', 'Turmero', 'Aragua', NULL, 1),
(11, '05080', 'LAS TEJERIAS', 'AV. BOLÍVAR, C.C. SANTA ROSA, LOCAL 5', 'Las Tejerías', 'Aragua', NULL, 1),
(12, '05120', 'LA ENCRUCIJADA', 'CARRETERA NACIONAL VÍA CÚA, SECTOR LA ENCRUCIJADA, C.C. EL ENCUENTRO', 'La Encrucijada', 'Aragua', NULL, 1),
(13, '07000', 'CIUDAD BOLIVAR', 'AV. LIBERTADOR, FRENTE AL HOSPITAL, C.C. PLAZA, PB LOCAL 1', 'Ciudad Bolívar', 'Bolívar', NULL, 1),
(14, '07010', 'ALTA VISTA', 'AV. GUAYANA, C.C. ORINOQUIA, NIVEL MEZANINA, LOCAL M-05', 'Ciudad Guayana', 'Bolívar', NULL, 1),
(15, '08000', 'VALENCIA CENTRO', 'CALLE PAEZ, ENTRE AVENIDA COLÓN Y CALLE LIBERTAD, C.C. GRAN BAZAR', 'Valencia', 'Carabobo', NULL, 1),
(16, '08010', 'SAN DIEGO', 'AV. DON JULIO CENTENO, C.C. METRÓPOLIS, LOCAL 1', 'San Diego', 'Carabobo', NULL, 1),
(17, '08020', 'PUERTO CABELLO', 'CALLE URDANETA, ENTRE CALLE SOLÍS Y PAEZ, C.C. PLAZA, LOCAL 1', 'Puerto Cabello', 'Carabobo', NULL, 1),
(18, '08040', 'GUACARA', 'AV. PÁEZ, C.C. MARACAY, LOCAL 1', 'Guacara', 'Carabobo', NULL, 1),
(19, '01010', 'LOS CAOBOS', 'AV. PANAMÁ CON AV. LIBERTADOR, QTA. SOCA, AL LADO DE AUDIVISION, C.A.', 'Caracas', 'Distrito Capital', NULL, 1),
(20, '01020', 'BELLO MONTE', 'AVENIDA LEONARDO DA VINCI PLAZA LINCOLN, QUINTA MOHEDANO, LOCAL 3', 'Caracas', 'Distrito Capital', NULL, 1),
(21, '01040', 'CENTRO', 'AVENIDA URDANETA, ENTRE CALLE MARRÓN Y PLAZA EL VENEZOLANO, EDIF. EDOARTE', 'Caracas', 'Distrito Capital', NULL, 1),
(22, '01050', 'CHACAO', 'AV. FRANCISCO DE MIRANDA, ENTRE CALLES DELICIAS Y PAEZ, EDIF. LOS SAMANES', 'Caracas', 'Distrito Capital', NULL, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `productos`
--

CREATE TABLE `productos` (
  `id` int(11) NOT NULL,
  `nombre` varchar(255) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `precio` decimal(10,2) DEFAULT NULL,
  `categoria` varchar(50) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `stock` int(11) NOT NULL DEFAULT 0,
  `imagen` varchar(255) DEFAULT NULL,
  `eliminado` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

--
-- Volcado de datos para la tabla `productos`
--

INSERT INTO `productos` (`id`, `nombre`, `descripcion`, `precio`, `categoria`, `activo`, `stock`, `imagen`, `eliminado`) VALUES
(1, 'Volante Deportivo de Carreras', 'Volante de carreras de gamuza negra con banda roja y costuras en contraste. Ideal para un agarre firme.', 150.00, '1', 1, 10, 'images/products/prod_68a351b99e9c72.55746334.png', 0),
(2, 'Volante de Fibra de Carbono con Pantalla', 'Volante de alta tecnología con acabado en fibra de carbono y una pantalla LED integrada para mostrar datos del vehículo.', 450.00, '1', 1, -1, 'images/products/prod_68a354f0a03966.16367928.png', 0),
(3, 'Volante Deportivo Cromado', 'Volante clásico con radios cromados y un aro de cuero negro. Perfecto para un toque retro y elegante.', 180.00, '1', 1, 8, 'images/products/prod_68a355663d3232.49447812.png', 0),
(4, 'Volante de Cuero Perforado', 'Volante de cuero negro con perforaciones para mejorar la transpiración y el agarre. Banda amarilla para un look deportivo.', 210.00, '1', 1, 12, 'images/products/prod_68a356b94aa7e9.07490446.png', 0),
(5, 'Volante de Cuero Liso', 'Volante de cuero liso, de tacto suave y alta calidad. Un diseño simple y atemporal para cualquier coche.', 195.00, '1', 1, 14, 'images/products/prod_68a355fe0cecb1.81104336.jpg', 0),
(6, 'Volante Clásico de Madera', 'Volante con aro de madera pulida y radios de aluminio. Un accesorio de lujo para vehículos clásicos y modernos.', 250.00, '1', 1, 13, 'images/products/prod_68a3574b45c287.09645345.png', 0),
(7, 'Volante de Competencia Personalizable', 'Volante de carreras con diseño ergonómico, costuras naranjas y forma de mariposa para un máximo control.', 300.00, '1', 1, 6, 'images/products/prod_68a357700596b8.55165132.png', 0),
(9, 'Volante Deportivo de Carreras', 'Volante de gamuza negra con banda naranja y acentos de fibra de carbono. Diseño de competición.', 280.00, '1', 1, 11, 'images/products/prod_68a358ac9c5d46.66490581.png', 0),
(10, 'Spoiler Frontal de Competición', 'Spoiler frontal de color negro mate, diseñado para aumentar el downforce y mejorar la estabilidad a altas velocidades.', 120.00, '2', 1, 15, 'images/products/prod_68a3587bb59515.94817488.png', 0),
(12, 'Difusor Trasero de Fibra de Carbono', 'Difusor trasero de fibra de carbono que ayuda a canalizar el flujo de aire bajo el vehículo para reducir la resistencia.', 180.00, '2', 1, 6, 'images/products/prod_68a3585303ab90.49581553.png', 0),
(13, 'Faldones Laterales de Fibra de Carbono', 'Juego de faldones laterales en fibra de carbono para mejorar el flujo de aire alrededor de los neumáticos.', 160.00, '2', 1, 8, 'images/products/prod_68a3582e0290f5.74469073.png', 0),
(14, 'Spoiler Delantero Deportivo', 'Spoiler delantero de diseño minimalista y deportivo. Fabricado en ABS resistente y acabado en negro brillante.', 95.00, '2', 1, 14, 'images/products/prod_68a3595845be26.00559542.png', 0),
(15, 'Alerón Trasero de Fibra de Carbono', 'Imponente alerón trasero de fibra de carbono de alto perfil. Ideal para coches de pista y drifters.', 350.00, '2', 1, 0, 'images/products/prod_68a3591913a148.43422080.png', 0),
(16, 'Difusor Trasero Negro', 'Difusor trasero negro con aletas aerodinámicas que optimizan el flujo de aire y le dan un aspecto de competición.', 150.00, '2', 1, 9, 'images/products/prod_68a358fdc61410.51000373.png', 1),
(20, 'Radiador de Alta Eficiencia', 'Radiador de aluminio de alto rendimiento. Mejora la disipación de calor para mantener el motor a una temperatura óptima.', 200.00, '3', 1, 10, 'images/products/prod_68a35f3765ade5.63548480.jpg', 0),
(21, 'Filtro de Aire de Alto Flujo', 'Filtro de aire cónico de alto flujo. Aumenta la entrada de aire al motor para una mejor combustión.', 50.00, '3', 1, 20, 'images/products/prod_68a35f59b137e8.54099846.jpg', 0),
(23, 'Turbo de Alto Rendimiento', 'Turbo de alto rendimiento con rodamientos de bolas. Proporciona una respuesta rápida del acelerador y una alta potencia.', 500.00, '3', 1, 0, 'images/products/prod_68a35e39bb1fc7.90109975.jpg', 0),
(25, 'Intercooler de Competición', 'Intercooler de gran capacidad. Reduce la temperatura del aire de admisión para aumentar la densidad y la potencia del motor.', 220.00, '3', 1, 0, 'images/products/prod_68a35ea81f6f52.05924478.jpg', 0),
(26, 'Colector de Escape de Alto Rendimiento', 'Colector de escape de acero inoxidable. Diseñado para optimizar el flujo de gases de escape y aumentar los caballos de fuerza.', 150.00, '3', 1, 9, 'images/products/prod_68a35ecc5bf675.69789436.jpg', 0),
(29, 'Aro de Aleación de 5 Radios', 'Aro de aleación de 5 radios dobles en color gris oscuro. Diseño agresivo y peso ligero.', 120.00, '4', 1, 10, 'images/products/prod_68a360e20a5bd0.90034381.png', 0),
(30, 'Aro de Aleación de Múltiples Radios', 'Aro de aleación de múltiples radios, acabado en gris oscuro. Ideal para un look de lujo y deportivo.', 140.00, '4', 1, 8, 'images/products/prod_68a36110c52a69.31129288.png', 0),
(31, 'Aro de Bronce con Borde Cromado', 'Aro de aleación de 6 radios en color bronce con borde cromado. Un estilo único y llamativo.', 160.00, '4', 1, 6, 'images/products/prod_68a3603f9dfaa0.83740895.jpg', 0),
(32, 'Tuercas de Rueda Multicolores', 'Juego de tuercas de rueda iridiscentes. Hechas de aluminio ligero y de alta resistencia.', 30.00, '4', 1, 25, 'images/products/prod_68a3606acc63a7.62271997.png', 0),
(34, 'Tornillos y Espaciadores Iridiscentes', 'Juego de tornillos y espaciadores de rueda con acabado iridiscente. Mejora la estética y el ajuste de las ruedas.', 45.00, '4', 1, 20, 'images/products/prod_68a360a2aaf3d5.32618799.png', 0),
(37, 'Aro de 10 Radios', 'Aro de 10 radios en color bronce oscuro, perfecto para un look vintage de carreras.', 130.00, '4', 1, 9, 'images/products/prod_68a3625975e069.73203389.png', 0),
(38, 'Aro Deportivo Negro Mate', 'Aro de 6 radios con un acabado en negro mate. Agresivo y moderno.', 105.00, '4', 1, 11, 'images/products/prod_68a361b4c81e85.82174074.png', 0),
(40, 'Pedal de Acelerador y Freno', 'Kit de pedales de aluminio antideslizantes. Mejora el control y la estética interior.', 40.00, '5', 1, 20, 'images/products/prod_68a3620e60d539.09345820.png', 0),
(41, 'Cubre Palanca de Cambios Roja', 'Funda de palanca de cambios de cuero rojo con costuras blancas. Un accesorio llamativo y deportivo.', 25.00, '5', 1, 30, 'images/products/prod_68a363092b1d26.21245891.png', 0),
(42, 'Pomo de Palanca de Cambios Estilo Samurai', 'Pomo de palanca de cambios con diseño de espada de samurái. Un detalle único y original para tu coche.', 55.00, '5', 1, 15, 'images/products/prod_68a361dc02e3b5.64717648.png', 0),
(43, 'Pomo de Palanca de Cambios JDM', 'Pomo de palanca de cambios estilo JDM de acrílico transparente con burbujas. Un clásico del tuning japonés.', 35.00, '5', 1, 22, 'images/products/prod_68a36328f05c23.65650707.jpg', 0),
(44, 'Asiento de Carreras de Fibra de Carbono', 'Asiento de carreras tipo bucket en fibra de carbono. Máxima sujeción y peso ultraligero.', 400.00, '5', 1, 1, 'images/products/prod_68a363c2b814f2.99989308.jpg', 0),
(47, 'Freno de Mano Hidráulico', 'Freno de mano hidráulico para drifting y rally. Proporciona una gran fuerza de bloqueo en las ruedas traseras.', 130.00, '5', 1, 10, 'images/products/prod_68a3643294e750.89799313.png', 0),
(48, 'Sistema de Frenos de Disco de Competición', 'Kit completo de frenos de disco de alto rendimiento, incluye pinzas, rotores y pastillas. Mejora la capacidad de frenado.', 550.00, '4', 1, 0, 'images/products/prod_68a3646b2eb6e9.30808539.jpg', 0),
(49, 'Freno de Mano de Carreras', 'Freno de mano para drift y rally. Ideal para derrapes y maniobras de precisión.', 90.00, '5', 1, 15, 'images/products/prod_68a3648bd067b3.39452044.jpg', 0),
(51, 'Disco de Embrague', 'Disco de embrague para drift diseñado para soportar las demandas únicas de esta disciplina, ofreciendo mayor resistencia, capacidad de transmisión de par y precisión en el acoplamiento, lo que se traduce en un mejor control y rendimiento durante el derrape', 160.00, '3', 1, 10, 'images/products/prod_68a50d58cb34e8.83067782.jpg', 0),
(52, 'Luces Traseras LED Secuenciales', 'Luces traseras con tecnología LED y función secuencial. Diseño moderno y llamativo.', 120.00, '8', 1, 15, 'images/products/prod_68a364e61365d5.31285044.png', 1),
(54, 'Amortiguadores de Competición', 'Amortiguadores de cuerpo roscado ajustables. Mejoran el manejo y la respuesta del coche en pista.', 250.00, '9', 1, 6, 'images/products/prod_68a364c7cf5083.24245251.png', 0),
(55, 'Kit de Suspensión Ajustable', 'Kit de muelles de suspensión en color amarillo. Permite ajustar la altura del coche y la rigidez de la suspensión.', 180.00, '9', 1, 9, 'images/products/prod_68a365295c8234.36301128.jpg', 0),
(56, 'Tapas de Válvula Doradas', 'Juego de tapas de válvula de metal en color dorado. Un pequeño detalle que marca la diferencia en las llantas.', 10.00, '4', 1, 30, 'images/products/prod_68a3644f4b2fb1.58406324.png', 0),
(57, 'Turbo x2', 'Aumenta los caballos de fuerza de tu motor y gana todas las carreras.', 100.00, '3', 1, 30, 'images/products/prod_68a3ab003a2374.89380488.png', 0);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `promociones`
--

CREATE TABLE `promociones` (
  `id` int(11) NOT NULL,
  `codigo` varchar(50) DEFAULT NULL,
  `tipo_descuento` enum('porcentaje','fijo') NOT NULL,
  `valor` decimal(10,2) NOT NULL,
  `fecha_inicio` datetime NOT NULL,
  `fecha_fin` datetime NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `monto_minimo` decimal(10,2) DEFAULT NULL,
  `categoria_id` int(11) DEFAULT NULL,
  `producto_id` int(11) DEFAULT NULL,
  `usos` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

--
-- Volcado de datos para la tabla `promociones`
--

INSERT INTO `promociones` (`id`, `codigo`, `tipo_descuento`, `valor`, `fecha_inicio`, `fecha_fin`, `activo`, `monto_minimo`, `categoria_id`, `producto_id`, `usos`) VALUES
(1, NULL, 'porcentaje', 20.00, '2025-08-20 20:40:00', '2025-08-20 23:00:00', 1, 50.00, NULL, NULL, 0),
(2, NULL, 'porcentaje', 30.00, '2025-08-22 23:00:00', '2025-08-23 12:00:00', 1, NULL, 1, NULL, 0),
(3, 'volantecode', 'porcentaje', 60.00, '2025-08-24 10:55:00', '2025-08-29 12:00:00', 1, NULL, NULL, 6, 0);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `usuario` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `token_activation` varchar(255) NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 0,
  `token_password_reset` varchar(255) DEFAULT NULL,
  `password_reset_expire` datetime DEFAULT NULL,
  `es_admin` int(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `usuario`, `password`, `email`, `token_activation`, `activo`, `token_password_reset`, `password_reset_expire`, `es_admin`) VALUES
(3, 'admin', '$2y$10$PmLOaiFAwdQfo8hfXnZDv.iFamCU9nOgBf5dkPp7git1YByKL.d7W', 'admin@admin.com', '', 1, NULL, NULL, 1),
(8, 'senna', '$2y$10$PmZ4dZRREAK.Q.fvs9aqKuvv2QFZHRvAZNlVHA3G6xwxDrM0IUtOW', 'senna@gmail.com', '', 1, NULL, NULL, 0);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `categorias`
--
ALTER TABLE `categorias`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indices de la tabla `clientes`
--
ALTER TABLE `clientes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `id_usuario` (`id_usuario`);

--
-- Indices de la tabla `compra`
--
ALTER TABLE `compra`
  ADD PRIMARY KEY (`id`),
  ADD KEY `promocion_id` (`promocion_id`),
  ADD KEY `promocion_id_2` (`promocion_id`),
  ADD KEY `fk_mrw_sucursal` (`mrw_sucursal_id`),
  ADD KEY `compra_ibfk_1` (`id_usuario`);

--
-- Indices de la tabla `detalle_compra`
--
ALTER TABLE `detalle_compra`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_compra` (`id_compra`);

--
-- Indices de la tabla `mrw_sucursales`
--
ALTER TABLE `mrw_sucursales`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `codigo_sucursal` (`codigo_sucursal`);

--
-- Indices de la tabla `productos`
--
ALTER TABLE `productos`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `promociones`
--
ALTER TABLE `promociones`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `categorias`
--
ALTER TABLE `categorias`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `clientes`
--
ALTER TABLE `clientes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de la tabla `compra`
--
ALTER TABLE `compra`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de la tabla `detalle_compra`
--
ALTER TABLE `detalle_compra`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `mrw_sucursales`
--
ALTER TABLE `mrw_sucursales`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT de la tabla `productos`
--
ALTER TABLE `productos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=58;

--
-- AUTO_INCREMENT de la tabla `promociones`
--
ALTER TABLE `promociones`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `clientes`
--
ALTER TABLE `clientes`
  ADD CONSTRAINT `fk_clientes_usuarios` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `compra`
--
ALTER TABLE `compra`
  ADD CONSTRAINT `compra_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `fk_mrw_sucursal` FOREIGN KEY (`mrw_sucursal_id`) REFERENCES `mrw_sucursales` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `detalle_compra`
--
ALTER TABLE `detalle_compra`
  ADD CONSTRAINT `detalle_compra_ibfk_1` FOREIGN KEY (`id_compra`) REFERENCES `compra` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
