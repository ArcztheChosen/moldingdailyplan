-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 27, 2026 at 07:12 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `molding_resin`
--

-- --------------------------------------------------------

--
-- Table structure for table `blend_inputs`
--

CREATE TABLE `blend_inputs` (
  `id` int(11) NOT NULL,
  `output_sack_no` char(7) NOT NULL,
  `input_sack_no` char(7) NOT NULL,
  `kg_used` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `blend_inputs`
--

INSERT INTO `blend_inputs` (`id`, `output_sack_no`, `input_sack_no`, `kg_used`) VALUES
(1, '2600003', '2600001', 10.00),
(2, '2600003', '2600002', 5.00),
(3, '2600008', '2600006', 20.00),
(4, '2600008', '2600007', 5.00);

-- --------------------------------------------------------

--
-- Table structure for table `grade_settings`
--

CREATE TABLE `grade_settings` (
  `resin_id` int(11) NOT NULL,
  `min_virgin_kg` decimal(12,2) NOT NULL DEFAULT 0.00,
  `min_recycled_kg` decimal(12,2) NOT NULL DEFAULT 0.00,
  `min_mixed_kg` decimal(12,2) NOT NULL DEFAULT 0.00,
  `max_regrind_pct` decimal(5,2) NOT NULL DEFAULT 25.00,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `grade_settings`
--

INSERT INTO `grade_settings` (`resin_id`, `min_virgin_kg`, `min_recycled_kg`, `min_mixed_kg`, `max_regrind_pct`, `updated_at`) VALUES
(230, 50.00, 10.00, 5.00, 25.00, '2026-11-26 07:46:26');

-- --------------------------------------------------------

--
-- Table structure for table `masterlist`
--

CREATE TABLE `masterlist` (
  `id` int(11) NOT NULL,
  `type` varchar(20) NOT NULL DEFAULT '',
  `partcode` varchar(100) NOT NULL,
  `weight` decimal(10,2) NOT NULL,
  `virgin_kg` decimal(12,2) NOT NULL DEFAULT 0.00,
  `recycled_kg` decimal(12,2) NOT NULL DEFAULT 0.00,
  `mixed_kg` decimal(12,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `masterlist`
--

INSERT INTO `masterlist` (`id`, `type`, `partcode`, `weight`, `virgin_kg`, `recycled_kg`, `mixed_kg`) VALUES
(100, 'ABS', 'ABS 500-322 PO431C BLACK', 25.00, 0.00, 0.00, 0.00),
(106, 'ABS', 'ABS TAIRILAC AG15A1-H 1H2E BLACK', 25.00, 25.00, 0.00, 0.00),
(112, 'ABS', 'ABS TAIRILAC NATURAL', 25.00, 5.00, 20.00, 0.00),
(115, 'ABS', 'ABS TLAC 500-322 NATURAL', 25.00, 0.00, 0.00, 0.00),
(117, 'ABS', 'ABS TLAC 500-322 BK-P0474 STD BLACK', 25.00, 0.00, 0.00, 0.00),
(126, 'ABS', 'ABS TOYOLAC 920-555 BS-P0492 EFS2', 25.00, 0.00, 0.00, 0.00),
(133, 'HDPE', 'HDPE LUBMER L5000 NATURAL', 25.00, 0.00, 0.00, 0.00),
(135, 'HIPS', 'HIPS PS STYRON 438 EBCK', 25.00, 0.00, 0.00, 0.00),
(151, 'PA', 'PA LEONA 1300S BLACK', 25.00, 0.00, 0.00, 0.00),
(152, 'PA', 'PA UNITIKA BLACK', 25.00, 0.00, 0.00, 0.00),
(155, 'PBT', 'PBT DURANEX 3102M DARK BLUE', 25.00, 0.00, 0.00, 0.00),
(156, 'PBT', 'PBT DURANEX 3102M DARK GRAY', 25.00, 0.00, 0.00, 0.00),
(157, 'PBT', 'PBT DURANEX 3102M ED3003 BLACK', 25.00, 0.00, 0.00, 0.00),
(161, 'PBT', 'PBT DURANEX 3102M RED', 25.00, 0.00, 0.00, 0.00),
(162, 'PBT', 'PBT DURANEX 3102M SC-T 4A701X ORANGE', 25.00, 0.00, 0.00, 0.00),
(163, 'PBT', 'PBT DURANEX 3102M SC-T 5716NX GREEN', 25.00, 0.00, 0.00, 0.00),
(164, 'PBT', 'PBT DURANEX 3102M SC-T 9H387X GRAY', 25.00, 0.00, 0.00, 0.00),
(169, 'PBT', 'PBT NOVADURAN 5510R BLACK', 25.00, 0.00, 0.00, 0.00),
(170, 'PBT', 'PBT NOVADURAN 5510R BLUE', 25.00, 0.00, 0.00, 0.00),
(172, 'PBT', 'PBT NOVADURAN 5510R WHITE', 25.00, 0.00, 0.00, 0.00),
(174, 'PBT', 'PBT NOVADURAN 5510R-1 GR1321K GREEN', 25.00, 0.00, 0.00, 0.00),
(181, 'PBT', 'PBT TORAYCON 1101G-30 NC NATURAL', 25.00, 0.00, 0.00, 0.00),
(192, 'PC', 'PC PANLITE L1250Y BLACK', 25.00, 0.00, 0.00, 0.00),
(196, 'PC+ABS', 'PC+ABS NOVALLOY S76 K1 950 33 BLACK', 25.00, 0.00, 0.00, 0.00),
(200, 'POM', 'POM AW-01 BLACK', 25.00, 0.00, 0.00, 0.00),
(202, 'POM', 'POM AW-01 NATURAL', 25.00, 0.00, 0.00, 0.00),
(203, 'POM', 'POM DURACON ES-5 BLACK', 25.00, 0.00, 0.00, 0.00),
(206, 'POM', 'POM DURACON M90-45 LV BLACK', 25.00, 0.00, 0.00, 0.00),
(207, 'POM', 'POM DURACON M90\'S BLACK', 25.00, 0.00, 0.00, 0.00),
(209, 'POM', 'POM DURACON NW-02 NATURAL', 25.00, 0.00, 0.00, 0.00),
(210, 'POM', 'POM DURACON SX-35 CF2002 NATURAL', 25.00, 0.00, 0.00, 0.00),
(214, 'POM', 'POM F20-03 E9000 BLACK', 25.00, 0.00, 0.00, 0.00),
(215, 'POM', 'POM F20-03 NATURAL', 25.00, 0.00, 0.00, 0.00),
(216, 'POM', 'POM FX-11J NATURAL', 25.00, 0.00, 0.00, 0.00),
(220, 'POM', 'POM IUPITAL F20-03 T7289 EDG2', 25.00, 0.00, 0.00, 0.00),
(224, 'POM', 'POM KEPITAL NX-20 NATURAL', 25.00, 0.00, 0.00, 0.00),
(225, 'POM', 'POM KOCETAL K300 NATURAL', 25.00, 0.00, 0.00, 0.00),
(227, 'POM', 'POM M25-44 BLACK', 25.00, 0.00, 0.00, 0.00),
(229, 'POM', 'POM M90-44 BLACK', 25.00, 0.00, 0.00, 0.00),
(230, 'POM', 'POM M90-44 NATURAL', 25.00, 14.50, 0.00, 10.00),
(234, 'POM', 'POM M90\'S NATURAL', 25.00, 0.00, 0.00, 0.00),
(235, 'POM', 'POM NW-02 BLACK', 25.00, 0.00, 0.00, 0.00),
(239, 'POM', 'POM POTICON AT342 NATURAL', 25.00, 0.00, 0.00, 0.00),
(240, 'POM', 'POM POTICON ATA342B BLACK', 25.00, 0.00, 0.00, 0.00),
(246, 'PP', 'PP OLEFORM TA BL2 BLACK', 25.00, 0.00, 0.00, 0.00),
(248, 'PP', 'PP SUPOL HT940H 1001 NATURAL', 25.00, 0.00, 0.00, 0.00),
(250, 'PP', 'PP SUPOL HT940H 8005 BLACK', 25.00, 0.00, 0.00, 0.00),
(253, 'PPE', 'PPE + PS NORYL N1050 BLACK', 25.00, 0.00, 0.00, 0.00),
(262, 'PS', 'PS HI STYRON 438 NATURAL', 25.00, 0.00, 0.00, 0.00),
(263, 'PS', 'PS SPECTROBLEND HIPS 700 BLACK', 25.00, 0.00, 0.00, 0.00),
(266, 'PS', 'PS STYROLUTION 495F SK-P0434C EBCK', 25.00, 0.00, 0.00, 0.00),
(267, 'PS', 'PS STYROLUTION 495F SW-P0481 ENB9', 25.00, 0.00, 0.00, 0.00),
(274, 'PS', 'PS STYRON 438 4H-X3916 EDG', 25.00, 0.00, 0.00, 0.00),
(275, 'PS', 'PS STYRON 438 4K-X0227 BLACK', 25.00, 0.00, 0.00, 0.00),
(276, 'PS', 'PS STYRON 438 4K-X3277 EBCK', 25.00, 0.00, 0.00, 0.00),
(277, 'PS', 'PS STYRON 438 4W-X6859 ENB9', 25.00, 0.00, 0.00, 0.00),
(278, 'PS', 'PS STYRON 438 4W-X6997 ENB8.5', 25.00, 0.00, 0.00, 0.00),
(302, 'TPE', 'TPE ELASTOMER AR750BT BLACK', 25.00, 0.00, 0.00, 0.00),
(364, 'POM', 'POM TENAC 7050 NATURAL', 25.00, 0.00, 0.00, 0.00),
(365, 'PP', 'PP OLEFORM TA NATURAL', 25.00, 0.00, 0.00, 0.00),
(366, 'PBT', 'PBT DURANEX 3100H ED3002 BLACK', 25.00, 0.00, 0.00, 0.00),
(369, 'POM', 'POM DURACON GH-25 NATURAL', 25.00, 0.00, 0.00, 0.00),
(370, 'PS', 'PS STYROLUTION 495F SW-P0461 ENB8.5', 25.00, 0.00, 0.00, 0.00),
(371, 'POM', 'POM IUPITAL F20-03 T7287 GRAY', 25.00, 0.00, 0.00, 0.00),
(372, 'PBT', 'PBT NOVADURAN 5010G30 BK888 BLACK', 25.00, 0.00, 0.00, 0.00),
(373, 'TPE', 'TPE TREXPRENE 3555N NATURAL', 25.00, 0.00, 0.00, 0.00),
(374, 'ABS', 'ABS TOYOLAC 700-X01U BK-P0252 BLACK', 25.00, 0.00, 0.00, 0.00),
(375, 'ABS', 'ABS TECHNO 130 DIF NATURAL', 25.00, 0.00, 0.00, 0.00),
(378, 'PPE', 'PPE XYRON Z552H A1A3301 BLACK', 25.00, 0.00, 0.00, 0.00),
(380, 'POM', 'POM DURACON M90-07 K90549 GRAY', 25.00, 0.00, 0.00, 0.00),
(384, 'PS', 'PS STYROLUTION 495F SR-P0468C EDGR2 RED', 25.00, 0.00, 0.00, 0.00),
(390, 'TSM', 'TSM 0SD402 BLACK', 25.00, 0.00, 0.00, 0.00),
(391, 'TSM', 'TSM 7SF412 BLUE', 25.00, 0.00, 0.00, 0.00),
(392, 'TSM', 'TSM 4SF256 RED', 25.00, 0.00, 0.00, 0.00),
(393, 'TSM', 'TSM 2SD600 YELLOW', 25.00, 0.00, 0.00, 0.00),
(394, 'TPE', 'TPE SANTOPRENE 8211-65 NATURAL', 25.00, 0.00, 0.00, 0.00),
(395, 'PPM', 'PPM 98022 GRAY', 25.00, 0.00, 0.00, 0.00),
(396, 'PC', 'PC IUPILON H-3000 VUR EFS4', 25.00, 0.00, 0.00, 0.00),
(397, 'PS', 'PS STYRON 3351 CPS-11208 LGR ENB8.5 WHITE', 25.00, 0.00, 0.00, 0.00),
(398, 'POM', 'POM DURACON M90-07 K30680 BLACK', 25.00, 0.00, 0.00, 0.00),
(400, 'PC+ABS', 'PC+ABS BAYBLEND FR3010IF 901510 BLACK', 25.00, 0.00, 0.00, 0.00),
(401, 'PPE', 'PPE XYRON 540Z 0K-X04714 A1A3301 BLACK', 25.00, 0.00, 0.00, 0.00),
(404, 'POM', 'POM DURACON TR-20 CF2001 NATURAL', 25.00, 0.00, 0.00, 0.00),
(405, 'PPE', 'PPE XYRON 300H BLACK', 25.00, 0.00, 0.00, 0.00),
(406, 'PC', 'PC PANLITE L-1225L BLACK', 25.00, 0.00, 0.00, 0.00),
(407, 'PC', 'PC PANLITE GN-3630H BLACK', 25.00, 0.00, 0.00, 0.00),
(408, 'PC', 'PC PANLITE LV-2225Y BLACK', 25.00, 0.00, 0.00, 0.00),
(411, 'PS', 'PS STYRON 685D 4S-X8420 EFS4 CLEAR', 25.00, 0.00, 0.00, 0.00),
(412, 'ABS', 'ABS GAR-011 (L85) S8W-G0358', 25.00, 0.00, 0.00, 0.00),
(413, 'ASA', 'ASA CLEAN', 20.00, 0.00, 0.00, 0.00),
(414, 'PC', 'PC IUPILON S3000 VR 9001 BLACK', 25.00, 0.00, 0.00, 0.00),
(415, 'ABS', 'ABS GAR-011 (L85) ENB8.5', 25.00, 25.00, 0.00, 0.00),
(416, 'TPE', 'MILASTOMER W600B BLACK', 25.00, 0.00, 0.00, 0.00),
(417, 'HIPS', 'HIPS-510 (H)F8W-G0057 ENB9', 25.00, 0.00, 0.00, 0.00),
(418, 'HIPS', 'HIPS -510 (H) F2B-G0351 EBCK', 25.00, 0.00, 0.00, 0.00),
(419, 'POM', 'POM POTICON AT303 BLACK', 25.00, 0.00, 0.00, 0.00),
(420, 'POM', 'POM KEPITAL NX-20 BLACK', 25.00, 0.00, 0.00, 0.00),
(421, 'PPE', 'PPE IUPIACE TH620 BLACK', 25.00, 0.00, 0.00, 0.00),
(422, 'PURGE', 'HI-PURGE 346X', 20.00, 0.00, 0.00, 0.00),
(423, 'HIPS', 'HIPS TPS-11184 BAK TPS 2551 EBCK', 25.00, 0.00, 0.00, 0.00),
(424, 'ABS', 'ABS 700-X01U BK-P0252 BK', 25.00, 0.00, 0.00, 0.00),
(425, 'ABS', 'ABS S8W-G0379 ENB 8.5', 25.00, 0.00, 0.00, 0.00),
(426, 'ABS', 'ABS TAIRILAC AG15A1-H 1H2E EBCK', 25.00, 0.00, 0.00, 0.00),
(427, 'ABS', 'ABS TAIRILAC AG15A1-H NATURAL', 25.00, 0.00, 0.00, 0.00),
(428, 'ABS', 'ABS TECHNO MUH N9-304 BLACK', 25.00, 0.00, 0.00, 0.00),
(429, 'ABS', 'ABS TLAC 500-322 BK-P0431C BLACK', 25.00, 0.00, 0.00, 0.00),
(430, 'ABS', 'ABS TLAC 500-322 PO431C BLACK', 25.00, 0.00, 0.00, 0.00),
(431, 'ABS', 'ABS TOYOLAC 920-555 BS-P0492 EFS2 BLACK', 25.00, 0.00, 0.00, 0.00),
(432, 'HIPS', 'HIPS 510 (H) F2B-G0351 EBCK BLACK', 25.00, 0.00, 0.00, 0.00),
(433, 'HIPS', 'HI-PS TPS-11184 BAK 2551 EBCK', 25.00, 0.00, 0.00, 0.00),
(434, 'PPE', 'NORYL N1050-BK1066 (BLACK)', 25.00, 0.00, 0.00, 0.00),
(435, 'PBT', 'NOVADURAN 5510R-1 BU1359K BLUE', 25.00, 0.00, 0.00, 0.00),
(436, 'PBT', 'PBT DURANEX 2002 NATURAL', 25.00, 0.00, 0.00, 0.00),
(437, 'PBT', 'PBT DURANEX 3102M SC-T 4A700X RED', 25.00, 0.00, 0.00, 0.00),
(438, 'PBT', 'PBT DURANEX 3102M SC-T7A832X DARK BLUE', 25.00, 0.00, 0.00, 0.00),
(439, 'PBT', 'PBT DURANEX 3102M SC-T9H598X DARK GRAY', 25.00, 0.00, 0.00, 0.00),
(440, 'PBT', 'PBT NOVA 5010G30 BK888', 25.00, 0.00, 0.00, 0.00),
(441, 'PBT', 'PBT NOVADURAN 5510R-1 BLACK', 25.00, 0.00, 0.00, 0.00),
(442, 'PBT', 'PBT NOVADURAN 5510R-1 GY1294K WHITE', 25.00, 0.00, 0.00, 0.00),
(443, 'PC+ABS', 'PC + ABS BAYBLEND FR3010 HF BLACK', 25.00, 0.00, 0.00, 0.00),
(444, 'PC+ABS', 'PC + ABS BAYBLEND FR3010 IF BLACK', 25.00, 0.00, 0.00, 0.00),
(445, 'PC+ABS', 'PC + ABS S76K1 95033 NOVALLOY BK', 25.00, 0.00, 0.00, 0.00),
(446, 'PC', 'PC-GF30 PANLITE GN-3630HX BLACK', 25.00, 0.00, 0.00, 0.00),
(447, 'POM', 'POM AW-01 NATURAL + M90-07 GRAY', 25.00, 0.00, 0.00, 0.00),
(448, 'POM', 'POM DELRIN 100PA NC10 NATURAL', 25.00, 0.00, 0.00, 0.00),
(449, 'POM', 'POM DURACON ES-5 CD3502 BLACK', 25.00, 0.00, 0.00, 0.00),
(450, 'POM', 'POM DURACON GH-25 CF3005 NATURAL', 25.00, 0.00, 0.00, 0.00),
(451, 'POM', 'POM DURACON M25-44 CD3068 BLACK', 25.00, 0.00, 0.00, 0.00),
(452, 'POM', 'POM DURACON M90-44 CD3068 BLACK', 25.00, 0.00, 0.00, 0.00),
(453, 'POM', 'POM DURACON M90-44 CF2001 NATURAL', 25.00, 0.00, 0.00, 0.00),
(454, 'POM', 'POM DURACON M90\'S CF2001 NATURAL', 25.00, 0.00, 0.00, 0.00),
(455, 'POM', 'POM DURACON NW-02 BLACK', 25.00, 0.00, 0.00, 0.00),
(456, 'POM', 'POM DURACON NW-02 NATURAL + M90-07 BLACK', 25.00, 0.00, 0.00, 0.00),
(457, 'POM', 'POM DURACON SX-35NATURAL+M90-7BLACK', 25.00, 0.00, 0.00, 0.00),
(458, 'POM', 'POM F20-03 T7287 EPG2', 25.00, 0.00, 0.00, 0.00),
(459, 'POM', 'POM IUPITAL 20-03 BLACK', 25.00, 0.00, 0.00, 0.00),
(460, 'POM', 'POM IUPITAL F20-03 E9000 BLACK', 25.00, 0.00, 0.00, 0.00),
(461, 'POM', 'POM IUPITAL F20-03 NATURAL', 25.00, 0.00, 0.00, 0.00),
(462, 'POM', 'POM M90 44 NATURAL + M90 -07 BLACK', 25.00, 0.00, 0.00, 0.00),
(463, 'POM', 'POM POTICON AT303B BLACK', 25.00, 0.00, 0.00, 0.00),
(464, 'POM', 'POM SX-35 CF 2002 + M90-07 BLACK (5%)', 25.00, 0.00, 0.00, 0.00),
(465, 'POM', 'POM SX-35 NATURAL + POM M90-07 BLACK', 25.00, 0.00, 0.00, 0.00),
(466, 'PP', 'PP OLEFORM TA N + PPM 98022 GRAY', 25.00, 0.00, 0.00, 0.00),
(467, 'PP', 'PP SUPOL NP156 BLACK', 25.00, 0.00, 0.00, 0.00),
(468, 'PPE', 'PPE + PS XYLON 300H BLACK', 25.00, 0.00, 0.00, 0.00),
(469, 'PPE', 'PPE IUPIACE TH620 9001B BLACK', 25.00, 0.00, 0.00, 0.00),
(470, 'PPE', 'PPE XYRON 540Z OK X4714 A1A3301 BLACK', 25.00, 0.00, 0.00, 0.00),
(471, 'PPE', 'PPE XYRON Z552H A1A330X BLACK', 25.00, 0.00, 0.00, 0.00),
(472, 'PS', 'PS 495F SK-P0434 BK BLACK', 25.00, 0.00, 0.00, 0.00),
(473, 'PS', 'PS 495F SW-P0461 WT', 25.00, 0.00, 0.00, 0.00),
(474, 'PS', 'PS 685D 4S-X8420 EFS4 CLEAR', 25.00, 0.00, 0.00, 0.00),
(475, 'PS', 'PS STYRON + TSM 0SD402(4%) BLACK', 25.00, 0.00, 0.00, 0.00),
(476, 'PS', 'PS STYRON + TSM 2SD600(4%) YELLOW', 25.00, 0.00, 0.00, 0.00),
(477, 'PS', 'PS STYRON + TSM 4SF256(4%) RED', 25.00, 0.00, 0.00, 0.00),
(478, 'PS', 'PS STYRON + TSM 7SF412(4%) BLUE', 25.00, 0.00, 0.00, 0.00),
(479, 'PS', 'PS STYRON + TSM OSD 402(4%) BLACK', 25.00, 0.00, 0.00, 0.00),
(480, 'PS', 'PS STYRON 438 FSP 4K- X3277 EBCK', 25.00, 0.00, 0.00, 0.00),
(481, 'PS', 'PS STYRON 438 FSP 4K-X0227 BLACK', 25.00, 0.00, 0.00, 0.00),
(482, 'POM', 'TENAC 7050 NATURAL', 25.00, 0.00, 0.00, 0.00),
(483, 'POM', 'TENAC 7050 NATURAL+TENAC TC020 BLACK', 25.00, 0.00, 0.00, 0.00),
(484, 'TPE', 'TPE TREXPRENE 3555 NJ NATURAL', 25.00, 0.00, 0.00, 0.00);

-- --------------------------------------------------------

--
-- Table structure for table `sacks`
--

CREATE TABLE `sacks` (
  `sack_no` char(7) NOT NULL,
  `resin_id` int(11) NOT NULL,
  `form` char(1) NOT NULL,
  `net_kg` decimal(10,2) NOT NULL,
  `remaining_kg` decimal(10,2) NOT NULL,
  `status` varchar(10) NOT NULL DEFAULT 'ACTIVE',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `registered_at` datetime DEFAULT NULL
) ;

--
-- Dumping data for table `sacks`
--

INSERT INTO `sacks` (`sack_no`, `resin_id`, `form`, `net_kg`, `remaining_kg`, `status`, `created_at`, `registered_at`) VALUES
('2600001', 230, 'V', 25.00, 14.50, 'ACTIVE', '2026-11-25 14:30:17', '2026-11-25 14:30:17'),
('2600002', 230, 'R', 5.00, 0.00, 'ACTIVE', '2026-11-25 14:30:31', '2026-11-25 14:30:31'),
('2600003', 230, 'M', 15.00, 10.00, 'ACTIVE', '2026-11-25 14:30:45', '2026-11-25 14:30:45'),
('2600004', 415, 'V', 25.00, 25.00, 'ACTIVE', '2026-11-25 14:42:00', '2026-11-25 14:42:00'),
('2600005', 106, 'V', 25.00, 25.00, 'ACTIVE', '2026-11-26 07:50:36', '2026-11-26 07:50:36'),
('2600006', 112, 'V', 25.00, 5.00, 'ACTIVE', '2026-11-26 15:04:29', '2026-11-26 15:04:47'),
('2600007', 112, 'R', 25.00, 20.00, 'ACTIVE', '2026-11-26 15:04:57', '2026-11-26 15:05:59'),
('2600008', 112, 'M', 25.00, 0.00, 'ACTIVE', '2026-11-26 15:06:57', '2026-11-26 15:35:18');

-- --------------------------------------------------------

--
-- Table structure for table `sack_counter`
--

CREATE TABLE `sack_counter` (
  `year_code` char(2) NOT NULL,
  `last_serial` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sack_counter`
--

INSERT INTO `sack_counter` (`year_code`, `last_serial`) VALUES
('26', 8);

-- --------------------------------------------------------

--
-- Table structure for table `sack_movements`
--

CREATE TABLE `sack_movements` (
  `id` int(11) NOT NULL,
  `sack_no` char(7) NOT NULL,
  `movement_type` varchar(20) NOT NULL,
  `kg` decimal(10,2) NOT NULL,
  `reference` varchar(100) DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sack_movements`
--

INSERT INTO `sack_movements` (`id`, `sack_no`, `movement_type`, `kg`, `reference`, `note`, `created_at`) VALUES
(1, '2600001', 'RECEIVED', 25.00, NULL, 'Received virgin sack', '2026-11-25 14:30:17'),
(2, '2600002', 'RECORDED', 5.00, NULL, 'From Granulator', '2026-11-25 14:30:31'),
(3, '2600003', 'BLEND_IN', 15.00, NULL, 'Blended', '2026-11-25 14:30:45'),
(4, '2600001', 'BLEND_OUT', 10.00, '2600003', 'Used in blend 2600003', '2026-11-25 14:30:45'),
(5, '2600002', 'BLEND_OUT', 5.00, '2600003', 'Used in blend 2600003', '2026-11-25 14:30:45'),
(6, '2600003', 'ISSUED', 5.00, 'IMM-05', 'Issued to machine', '2026-11-25 14:31:01'),
(7, '2600001', 'RETURNED', 2.00, NULL, 'Returned unused material', '2026-11-25 14:31:15'),
(8, '2600004', 'RECEIVED', 25.00, NULL, 'Received virgin sack', '2026-11-25 14:42:00'),
(9, '2600001', 'ISSUED', 3.00, 'IMM-06', 'Scanned OUT', '2026-11-25 15:53:33'),
(10, '2600001', 'RETURNED', 1.00, NULL, 'Scanned IN', '2026-11-25 15:53:41'),
(11, '2600001', 'ADJUSTED', 0.50, NULL, 'Physical count (15.00 → 14.50 kg)', '2026-11-26 07:47:54'),
(12, '2600005', 'RECEIVED', 25.00, NULL, 'Received virgin sack', '2026-11-26 07:50:36'),
(13, '2600006', 'LABELED', 25.00, NULL, 'Label printed - PrintLabel on PTI-029', '2026-11-26 15:04:29'),
(14, '2600006', 'RECEIVED', 25.00, NULL, 'Received virgin sack', '2026-11-26 15:04:47'),
(15, '2600007', 'LABELED', 25.00, NULL, 'Label printed - PrintLabel on PTI-029', '2026-11-26 15:04:57'),
(16, '2600007', 'RECORDED', 25.00, NULL, 'From Granulator', '2026-11-26 15:05:59'),
(17, '2600008', 'LABELED', 25.00, NULL, 'Mixed label printed - Blended V 80% / R 20%', '2026-11-26 15:06:57'),
(18, '2600006', 'BLEND_OUT', 20.00, '2600008', 'Used in mix 2600008', '2026-11-26 15:06:57'),
(19, '2600007', 'BLEND_OUT', 5.00, '2600008', 'Used in mix 2600008', '2026-11-26 15:06:57'),
(20, '2600008', 'BLEND_IN', 25.00, NULL, 'Mixed sack registered', '2026-11-26 15:35:18'),
(21, '2600008', 'ISSUED', 25.00, 'testmachine', 'Scanned OUT', '2026-11-26 15:36:31');

-- --------------------------------------------------------

--
-- Table structure for table `stock_transactions`
--

CREATE TABLE `stock_transactions` (
  `id` bigint(20) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `resin_id` int(11) NOT NULL,
  `form` char(1) NOT NULL,
  `direction` char(3) NOT NULL,
  `action` varchar(20) NOT NULL,
  `kg` decimal(10,2) NOT NULL,
  `balance_after` decimal(12,2) NOT NULL,
  `sack_no` char(7) DEFAULT NULL,
  `reference` varchar(100) DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL
) ;

--
-- Dumping data for table `stock_transactions`
--

INSERT INTO `stock_transactions` (`id`, `created_at`, `resin_id`, `form`, `direction`, `action`, `kg`, `balance_after`, `sack_no`, `reference`, `note`) VALUES
(1, '2026-11-25 15:51:24', 230, 'V', 'IN', 'OPENING', 17.00, 17.00, NULL, NULL, 'Opening balance'),
(2, '2026-11-25 15:51:24', 415, 'V', 'IN', 'OPENING', 25.00, 25.00, NULL, NULL, 'Opening balance'),
(3, '2026-11-25 15:51:24', 230, 'M', 'IN', 'OPENING', 10.00, 10.00, NULL, NULL, 'Opening balance'),
(4, '2026-11-25 15:53:33', 230, 'V', 'OUT', 'ISSUED', 3.00, 14.00, '2600001', 'IMM-06', 'Scanned OUT'),
(5, '2026-11-25 15:53:41', 230, 'V', 'IN', 'RETURNED', 1.00, 15.00, '2600001', NULL, 'Scanned IN'),
(6, '2026-11-26 07:47:54', 230, 'V', 'OUT', 'ADJUST', 0.50, 14.50, '2600001', NULL, 'Physical count'),
(7, '2026-11-26 07:50:36', 106, 'V', 'IN', 'RECEIVED', 25.00, 25.00, '2600005', NULL, 'Received virgin sack'),
(8, '2026-11-26 15:04:47', 112, 'V', 'IN', 'RECEIVED', 25.00, 25.00, '2600006', NULL, 'Received virgin sack'),
(9, '2026-11-26 15:05:59', 112, 'R', 'IN', 'RECORDED', 25.00, 25.00, '2600007', NULL, 'From Granulator'),
(10, '2026-11-26 15:06:57', 112, 'V', 'OUT', 'BLEND_OUT', 20.00, 5.00, '2600006', '2600008', 'Used in mix 2600008'),
(11, '2026-11-26 15:06:57', 112, 'R', 'OUT', 'BLEND_OUT', 5.00, 20.00, '2600007', '2600008', 'Used in mix 2600008'),
(12, '2026-11-26 15:35:18', 112, 'M', 'IN', 'BLEND_IN', 25.00, 25.00, '2600008', NULL, 'Mixed sack registered'),
(13, '2026-11-26 15:36:31', 112, 'M', 'OUT', 'ISSUED', 25.00, 0.00, '2600008', 'testmachine', 'Scanned OUT');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `blend_inputs`
--
ALTER TABLE `blend_inputs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_blend_output` (`output_sack_no`),
  ADD KEY `fk_blend_input` (`input_sack_no`);

--
-- Indexes for table `grade_settings`
--
ALTER TABLE `grade_settings`
  ADD PRIMARY KEY (`resin_id`);

--
-- Indexes for table `masterlist`
--
ALTER TABLE `masterlist`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_partcode` (`partcode`);

--
-- Indexes for table `sacks`
--
ALTER TABLE `sacks`
  ADD PRIMARY KEY (`sack_no`),
  ADD KEY `idx_sacks_resin_form` (`resin_id`,`form`),
  ADD KEY `idx_sacks_status` (`status`);

--
-- Indexes for table `sack_counter`
--
ALTER TABLE `sack_counter`
  ADD PRIMARY KEY (`year_code`);

--
-- Indexes for table `sack_movements`
--
ALTER TABLE `sack_movements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_movements_sack` (`sack_no`);

--
-- Indexes for table `stock_transactions`
--
ALTER TABLE `stock_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_stock_resin` (`resin_id`,`created_at`),
  ADD KEY `idx_stock_form` (`form`,`created_at`),
  ADD KEY `idx_stock_sack` (`sack_no`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `blend_inputs`
--
ALTER TABLE `blend_inputs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `sack_movements`
--
ALTER TABLE `sack_movements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `stock_transactions`
--
ALTER TABLE `stock_transactions`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `blend_inputs`
--
ALTER TABLE `blend_inputs`
  ADD CONSTRAINT `fk_blend_input` FOREIGN KEY (`input_sack_no`) REFERENCES `sacks` (`sack_no`),
  ADD CONSTRAINT `fk_blend_output` FOREIGN KEY (`output_sack_no`) REFERENCES `sacks` (`sack_no`);

--
-- Constraints for table `grade_settings`
--
ALTER TABLE `grade_settings`
  ADD CONSTRAINT `fk_gs_resin` FOREIGN KEY (`resin_id`) REFERENCES `masterlist` (`id`);

--
-- Constraints for table `sacks`
--
ALTER TABLE `sacks`
  ADD CONSTRAINT `fk_sacks_resin` FOREIGN KEY (`resin_id`) REFERENCES `masterlist` (`id`);

--
-- Constraints for table `sack_movements`
--
ALTER TABLE `sack_movements`
  ADD CONSTRAINT `fk_movements_sack` FOREIGN KEY (`sack_no`) REFERENCES `sacks` (`sack_no`);

--
-- Constraints for table `stock_transactions`
--
ALTER TABLE `stock_transactions`
  ADD CONSTRAINT `fk_stock_resin` FOREIGN KEY (`resin_id`) REFERENCES `masterlist` (`id`),
  ADD CONSTRAINT `fk_stock_sack` FOREIGN KEY (`sack_no`) REFERENCES `sacks` (`sack_no`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
