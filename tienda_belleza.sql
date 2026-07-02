SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

-- Estructura de tabla para la tabla `detalle_pedido`

CREATE TABLE `detalle_pedido` (
  `id_detalle` int(11) NOT NULL,
  `id_pedido` int(11) NOT NULL,
  `id_producto` int(11) NOT NULL,
  `producto` varchar(150) NOT NULL,
  `cantidad` int(11) NOT NULL,
  `precio_unitario` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Estructura de tabla para la tabla `pedidos`

CREATE TABLE `pedidos` (
  `id_pedido` int(11) NOT NULL,
  `numero_pedido` varchar(40) NOT NULL,
  `id_usuario` int(11) DEFAULT NULL,
  `nombre_cliente` varchar(120) NOT NULL,
  `correo_cliente` varchar(150) NOT NULL,
  `metodo_pago` varchar(80) NOT NULL,
  `tipo_entrega` varchar(80) NOT NULL,
  `sucursal` varchar(120) NOT NULL,
  `estado` varchar(40) NOT NULL DEFAULT 'Pendiente',
  `total` decimal(10,2) NOT NULL,
  `fecha_pedido` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- Estructura de tabla para la tabla `productos`

CREATE TABLE `productos` (
  `id_producto` int(11) NOT NULL,
  `descripcion` varchar(150) NOT NULL,
  `descripcion_larga` text DEFAULT NULL,
  `categoria` varchar(50) NOT NULL,
  `precio` decimal(10,2) NOT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `imagen` varchar(255) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `productos` (`id_producto`, `descripcion`, `descripcion_larga`, `categoria`, `precio`, `stock`, `imagen`) VALUES
(1, 'BB CREAM PINK UP\r\n', 'Base de maquillaje que ayuda a unificar el tono de la piel y dar un acabado natural ideal para maquillaje diario.', 'MAQUILLAJE', '120.00', 14, 'Imagenes/BB CREAM PINK UP.png'),
(2, 'MEGA COVER PINK UP', 'Base de maquillaje de alta covertura, ideal para un maquillaje cargado.', 'MAQUILLAJE', '170.00', 12, 'Imagenes/MEGA COVER PINK UP.png'),
(3, 'MATTE 12H PINK UP', 'Base de aquillaje de cobertura media, ideal para un maquillaje diario que dura hasta 12 horas.', 'MAQUILLAJE', '220.00', 8, 'Imagenes/MATTE 12H PINK UP.png'),
(4, 'BASE BISSÚ', 'Base de maquillaje ideal para pieles mixtas dando un acabado natural.', 'MAQUILLAJE', '150.00', 20, 'Imagenes/BASE BISSU.png'),
(5, 'SUPER STAY 12H MAYBELLINE', 'Base de maquillaje imperceptible en la piel con acabado natural con la opción de mayor cobertura siendo construible.', 'MAQUILLAJE', '330.00', 6, 'Imagenes/SUPER STAY 12H MAYBELLINE.png'),
(6, 'BASE MOIRA', 'Base de maquillaje de alta cobertura, ideal para todo tipo de piel', 'MAQUILLAJE', '450.00', 5, 'Imagenes/BASE MOIRA.png'),
(7, 'CORECTOR LÍQUIDO PINK UP', 'Permite cubrir imperfecciones debido a su alta cobertura y aportar mayor definición al maquillaje del rostro.', 'MAQUILLAJE', '90.00', 14, 'Imagenes/CORECTOR LIQUIDO PINK UP.png'),
(8, 'CORRECTOR LÍQUIDO BISSÚ', 'Permite cubrir imperfecciones y aportar mayor definición al maquillaje del rostro ideal para pieles mixtas.', 'MAQUILLAJE', '70.00', 21, 'Imagenes/CORRECTOR LIQUIDO BISSU.png'),
(9, 'CORRECTOR BARRA BISSÚ', 'Permite cubrir imperfecciones y aportar mayor definición al maquillaje del rostro ideal para pieles mixtas', 'MAQUILLAJE', '35.00', 30, 'Imagenes/CORRECTOR BARRA BISSU.png'),
(10, 'CORRECTOR LIQUIDO MAYBELLINE', 'Permite cubrir imperfecciones y aportar mayor definición al maquillaje del rostro debido a su presentación con esponjita permite un mayor difuminado.', 'MAQUILLAJE', '180.00', 9, 'Imagenes/CORRECTOR LIQUIDO MAYBELLINE.png'),
(11, 'CORRECTOR CON BROCHA SANIYE', 'Permite cubrir imperfecciones y aportar mayor definición al maquillaje del rostro debido a su presentación en brocha permite una mayor precisión.', 'MAQUILLAJE', '30.00', 25, 'Imagenes/CORRECTOR CON BROCHA SANIYE.png'),
(12, 'MÁSCARA DE PESTAÑAS DE PROSA', 'Ayuda a resaltar las pestañas, dando volumen y definición para un acabado más intenso.', 'MAQUILLAJE', '45.00', 28, 'Imagenes/Mascara de pestañas Prosa.png'),
(13, 'Máscara de pestañas AND', 'Máscara de pestañas AND ayuda a resaltar las pestañas, dando volumen y definición para un acabado más intenso.', 'MAQUILLAJE', '25.00', 35, 'Imagenes/Mascara de pestañas AND.png'),
(14, 'Máscara de pestañas Explosiva', 'Máscara de pestañas Explosiva ayuda a resaltar las pestañas, dando volumen y definición para un acabado más intenso.', 'MAQUILLAJE', '45.00', 17, 'Imagenes/Mascara de pestañas Explosiva.png'),
(15, 'Máscara de pestañas Ultra lashes Pink Up', 'Máscara de pestañas Ultra lashes Pink Up ayuda a resaltar las pestañas, dando volumen y definición para un acabado más intenso.', 'MAQUILLAJE', '115.00', 11, 'Imagenes/Mascara de pestañas Ultra lashes Pink Up.png'),
(16, 'Máscara de pestañas Sky High Maybelline', 'Máscara de pestañas Sky High Maybelline ayuda a resaltar las pestañas, dando volumen y definición para un acabado más intenso.', 'MAQUILLAJE', '290.00', 7, 'Imagenes/Mascara de pestañas Sky High Maybelline.png'),
(17, 'MATTE INK MAYBELLINE', 'MATTE INK MAYBELLINE es ideal para dar color y acabado a los labios, complementando cualquier look de maquillaje.', 'MAQUILLAJE', '180.00', 13, 'Imagenes/MATTE INK MAYBELLINE.png'),
(18, 'LIP OIL NYX', 'LIP OIL NYX es ideal para dar color y acabado a los labios, complementando cualquier look de maquillaje.', 'MAQUILLAJE', '250.00', 10, 'Imagenes/LIP OIL NYX.png'),
(19, 'TEDDY TEEN MAYBELLINE', 'TEDDY TEEN MAYBELLINE es ideal para dar color y acabado a los labios, complementando cualquier look de maquillaje.', 'MAQUILLAJE', '250.00', 6, 'Imagenes/TEDDY TEEN MAYBELLINE.png'),
(20, 'Gloss bissú', 'Gloss bissú es ideal para dar color y acabado a los labios, complementando cualquier look de maquillaje.', 'MAQUILLAJE', '60.00', 24, 'Imagenes/Gloss bissu.png'),
(21, 'Tintas pink up', 'Tintas pink up es ideal para dar color y acabado a los labios, complementando cualquier look de maquillaje.', 'MAQUILLAJE', '80.00', 19, 'Imagenes/Tintas pink up.png'),
(22, 'Rubor bissú', 'Rubor bissú aporta color a las mejillas y ayuda a lograr un efecto fresco y natural.', 'MAQUILLAJE', '60.00', 21, 'Imagenes/Rubor bissu.png'),
(23, 'Rubor Saniye', 'Rubor Saniye aporta color a las mejillas y ayuda a lograr un efecto fresco y natural.', 'MAQUILLAJE', '30.00', 31, 'Imagenes/Rubor Saniye.png'),
(24, 'Rubor en barra', 'Rubor en barra aporta color a las mejillas y ayuda a lograr un efecto fresco y natural.', 'MAQUILLAJE', '35.00', 26, 'Imagenes/Rubor en barra.png'),
(25, 'Rubor en crema italia deluxe', 'Rubor en crema italia deluxe aporta color a las mejillas y ayuda a lograr un efecto fresco y natural.', 'MAQUILLAJE', '60.00', 14, 'Imagenes/Rubor en crema italia deluxe.png'),
(26, 'Limpiador en aceite Cerave', 'Limpiador en aceite Cerave ayuda a limpiar el rostro y retirar impurezas como parte de la rutina diaria de skincare.', 'SkinCare', '450.00', 4, 'Imagenes/Limpiador en aceite Cerave.png'),
(27, 'Limpiador facial Saniye', 'Limpiador facial Saniye ayuda a limpiar el rostro y retirar impurezas como parte de la rutina diaria de skincare.', 'SkinCare', '80.00', 23, 'Imagenes/Limpiador facial Saniye.png'),
(28, 'Limpiador facial Garnier', 'Limpiador facial Garnier ayuda a limpiar el rostro y retirar impurezas como parte de la rutina diaria de skincare.', 'SkinCare', '170.00', 15, 'Imagenes/Limpiador facial Garnier.png'),
(29, 'Tónico Acido Salicilico KJ', 'Tónico Acido Salicilico KJ complementa la limpieza facial y prepara la piel antes de aplicar otros productos de cuidado.', 'SkinCare', '75.00', 18, 'Imagenes/Tonico Acido Salicilico KJ.png'),
(30, 'Tónico Acido Hialuronico Colorton', 'Tónico Acido Hialuronico Colorton complementa la limpieza facial y prepara la piel antes de aplicar otros productos de cuidado.', 'SkinCare', '120.00', 12, 'Imagenes/Tonico Acido Hialuronico Colorton.png'),
(31, 'Agua de Rosas Damaris', 'Agua de Rosas Damaris es un producto de SkinCare disponible en el catálogo de Tienda de Belleza.', 'SkinCare', '60.00', 26, 'Imagenes/Agua de Rosas Damaris.png'),
(32, 'Serum Vitamina C Garnier', 'Serum Vitamina C Garnier es un producto de cuidado facial diseñado para mejorar la apariencia de la piel dentro de la rutina de skincare.', 'SkinCare', '250.00', 9, 'Imagenes/Serum Vitamina C Garnier.png'),
(33, 'Serum aclarante By Apple', 'Serum aclarante By Apple es un producto de cuidado facial diseñado para mejorar la apariencia de la piel dentro de la rutina de skincare.', 'SkinCare', '220.00', 8, 'Imagenes/Serum aclarante By Apple.png'),
(34, 'Serum Retinol Colorton', 'Serum Retinol Colorton es un producto de cuidado facial diseñado para mejorar la apariencia de la piel dentro de la rutina de skincare.', 'SkinCare', '120.00', 15, 'Imagenes/Serum Retinol Colorton.png'),
(35, 'Serum Acido Hialuronico Loreal Pris', 'Serum Acido Hialuronico Loreal Pris es un producto de cuidado facial diseñado para mejorar la apariencia de la piel dentro de la rutina de skincare.', 'SkinCare', '245.00', 10, 'Imagenes/Serum Acido Hialuronico Loreal Pris.png'),
(36, 'Desmaquillante bifásico Garnier', 'Desmaquillante bifásico Garnier facilita el retiro de maquillaje e impurezas de forma práctica.', 'SkinCare', '135.00', 13, 'Imagenes/Desmaquillante bifasico Garnier.png'),
(37, 'Desmaquillante bifásico Ponds', 'Desmaquillante bifásico Ponds facilita el retiro de maquillaje e impurezas de forma práctica.', 'SkinCare', '120.00', 17, 'Imagenes/Desmaquillante bifasico Ponds.png'),
(38, 'Bloqueador solar Hawaii Tropic', 'Bloqueador solar Hawaii Tropic ayuda a proteger la piel de la exposición solar y puede integrarse en la rutina diaria.', 'SkinCare', '245.00', 6, 'Imagenes/Bloqueador solar Hawaii Tropic.png'),
(39, 'Crema de te verde', 'Crema de te verde ayuda a hidratar y cuidar la piel durante la rutina facial.', 'SkinCare', '150.00', 20, 'Imagenes/Crema de te verde.png'),
(40, 'Bloqueador solar nivea control brillo', 'Bloqueador solar nivea control brillo ayuda a proteger la piel de la exposición solar y puede integrarse en la rutina diaria.', 'SkinCare', '245.00', 6, 'Imagenes/Bloqueador solar nivea control brillo.png'),
(41, 'Bloqueador solar ponds', 'Bloqueador solar ponds ayuda a proteger la piel de la exposición solar y puede integrarse en la rutina diaria.', 'SkinCare', '170.00', 11, 'Imagenes/Bloqueador solar ponds.png'),
(42, 'Kits serums centella', 'Kits serums centella es un producto de cuidado facial diseñado para mejorar la apariencia de la piel dentro de la rutina de skincare.', 'SkinCare', '750.00', 3, 'Imagenes/Kits serums centella.png'),
(43, 'Toallitas tonificantes', 'Toallitas tonificantes facilita el retiro de maquillaje e impurezas de forma práctica.', 'SkinCare', '350.00', 0, 'Imagenes/Toallitas tonificantes.png'),
(44, 'Toallitas desmaquillantes by apple', 'Toallitas desmaquillantes by apple facilita el retiro de maquillaje e impurezas de forma práctica.', 'SkinCare', '45.00', 29, 'Imagenes/Toallitas desmaquillantes by apple.png'),
(45, 'Diademas para skin care', 'Diademas para skin care es un accesorio práctico para mantener el rostro despejado durante la rutina de skincare.', 'SkinCare', '45.00', 34, 'Imagenes/Diademas para skin care.png'),
(46, 'Muñequeras', 'Muñequeras es un accesorio práctico para mantener el rostro despejado durante la rutina de skincare.', 'SkinCare', '35.00', 31, 'Imagenes/Muñequeras.png'),
(47, 'Pads de algodón zuum', 'Pads de algodón zuum facilita el retiro de maquillaje e impurezas de forma práctica.', 'SkinCare', '45.00', 25, 'Imagenes/Pads de algodon zuum.png'),
(48, 'Pads desmaquillantes', 'Pads desmaquillantes facilita el retiro de maquillaje e impurezas de forma práctica.', 'SkinCare', '30.00', 28, 'Imagenes/Pads desmaquillantes.png'),
(49, 'Cepillo Facial', 'Cepillo Facial ayuda a complementar la limpieza facial con una aplicación práctica.', 'SkinCare', '25.00', 22, 'Imagenes/Cepillo Facial.png'),
(50, 'Kit para quitar granitos', 'Kit para quitar granitos reúne productos útiles para complementar la rutina de cuidado personal.', 'SkinCare', '25.00', 18, 'Imagenes/Kit para quitar granitos.png');

-- Estructura de tabla para la tabla `usuarios`
CREATE TABLE `usuarios` (
  `id_usuario` int(11) NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `correo` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `fecha_registro` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Indices de la tabla `detalle_pedido`
ALTER TABLE `detalle_pedido`
  ADD PRIMARY KEY (`id_detalle`);

-- Indices de la tabla `pedidos`
ALTER TABLE `pedidos`
  ADD PRIMARY KEY (`id_pedido`),
  ADD UNIQUE KEY `numero_pedido` (`numero_pedido`);

-- Indices de la tabla `productos`
ALTER TABLE `productos`
  ADD PRIMARY KEY (`id_producto`);

-- Indices de la tabla `usuarios`
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `correo` (`correo`);

-- AUTO_INCREMENT de las tablas volcadas
-- AUTO_INCREMENT de la tabla `detalle_pedido`
ALTER TABLE `detalle_pedido`
  MODIFY `id_detalle` int(11) NOT NULL AUTO_INCREMENT;

-- AUTO_INCREMENT de la tabla `pedidos`
ALTER TABLE `pedidos`
  MODIFY `id_pedido` int(11) NOT NULL AUTO_INCREMENT;

-- AUTO_INCREMENT de la tabla `usuarios`
ALTER TABLE `usuarios`
  MODIFY `id_usuario` int(11) NOT NULL AUTO_INCREMENT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
