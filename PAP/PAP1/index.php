<?php
// Ligação à base de dados
require_once 'db.php'; // Certifica-te que tens este ficheiro com a ligação $conn

// Consulta às reservas confirmadas
$reservas_confirmadas = [];
$stmt = $conn->prepare("SELECT c.nome FROM reservas r JOIN clientes c ON r.id_cliente = c.id_cliente WHERE r.estado = ?");
$estado = 'Confirmada';
$stmt->bind_param("s", $estado);
$stmt->execute();
$result = $stmt->get_result();

while ($reserva = $result->fetch_assoc()) {
    $reservas_confirmadas[] = $reserva['nome'];
}

$stmt->close();

// Consulta às reservas em verificação
$reservas_verificacao = [];
$stmt = $conn->prepare("SELECT c.nome FROM reservas r JOIN clientes c ON r.id_cliente = c.id_cliente WHERE r.estado = ?");
$estado_ver = 'em verificação';
$stmt->bind_param("s", $estado_ver);
$stmt->execute();
$result = $stmt->get_result();
while ($reserva = $result->fetch_assoc()) {
    $reservas_verificacao[] = $reserva['nome'];
}
$stmt->close();
$conn->close();

// Função para verificar limite de reservas para o dia
function limiteReservasAtingido($conn, $data) {
    $stmt = $conn->prepare("SELECT SUM(n_pessoas) FROM reservas WHERE data = ? AND estado IN ('Pendente','Confirmada','em verificação')");
    $stmt->bind_param('s', $data);
    $stmt->execute();
    $stmt->bind_result($total);
    $stmt->fetch();
    $stmt->close();
    return ($total >= 276);
}

// Função para verificar conflito de eventos especiais
function conflitoEventoEspecial($conn, $data, $hora_inicio, $n_evento, $id_reserva_atual = null) {
    // Primeiro, verificar se já existe algum evento especial neste dia
    $sql = "SELECT evento FROM reservas WHERE data = ? AND evento != 'casual' AND estado IN ('Pendente','Confirmada','em verificação')";
    if ($id_reserva_atual) {
        $sql .= " AND id_reserva != ?";
    }
    
    $stmt = $conn->prepare($sql);
    if ($id_reserva_atual) {
        $stmt->bind_param('si', $data, $id_reserva_atual);
    } else {
        $stmt->bind_param('s', $data);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    // Se já existe algum evento especial (casamento, batizado, aniversário ou empresa)
    while ($row = $result->fetch_assoc()) {
        if (in_array($row['evento'], ['casamentos', 'batizados', 'aniversarios', 'empresa'])) {
            return true; // Bloqueia qualquer nova reserva
        }
    }
    
    // Se estamos tentando adicionar um evento especial
    if ($n_evento !== 'casual') {
        // Verificar se já existe qualquer reserva neste dia
        $sql = "SELECT COUNT(*) as total FROM reservas WHERE data = ? AND estado IN ('Pendente','Confirmada','em verificação')";
        if ($id_reserva_atual) {
            $sql .= " AND id_reserva != ?";
        }
        
        $stmt = $conn->prepare($sql);
        if ($id_reserva_atual) {
            $stmt->bind_param('si', $data, $id_reserva_atual);
        } else {
            $stmt->bind_param('s', $data);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        
        // Se já existe alguma reserva, não permite adicionar evento especial
        if ($row['total'] > 0) {
            return true;
        }
    }
    
    return false;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <!-- Basic -->
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">

    <!-- Mobile Metas -->
    <meta name="viewport" content="width=device-width, maximum-scale=1, initial-scale=1, user-scalable=0">

    <!-- Site Metas -->
    <title>Barriga Cheia - Bem Vindo</title>
    <meta name="keywords" content="">
    <meta name="description" content="">
    <meta name="author" content="">

    <!-- Site Icons -->
    <link rel="shortcut icon" href="images/favicon.ico" type="image/x-icon" />
    <link rel="apple-touch-icon" href="images/apple-touch-icon.png">

    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <!-- Site CSS -->
    <link rel="stylesheet" href="css/style.css">
    <!-- Responsive CSS -->
    <link rel="stylesheet" href="css/responsive.css">
    <!-- color -->
    <link id="changeable-colors" rel="stylesheet" href="css/colors/orange.css" />

    <!-- Modernizer -->
    <script src="js/modernizer.js"></script>

    <!--[if lt IE 9]>
      <script src="https://oss.maxcdn.com/libs/html5shiv/3.7.0/html5shiv.js"></script>
      <script src="https://oss.maxcdn.com/libs/respond.js/1.4.2/respond.min.js"></script>
    <![endif]-->

    <!-- Flatpickr CSS -->
     <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

</head>

<body>
    <div id="loader">
        <div id="status"></div>
    <!-- start site-header -->
    </div>
    <div id="site-header">
        <header id="header" class="header-block-top">
            <div class="container">
                <div class="row">
                    <div class="main-menu">
                        <!-- navbar -->
                        <nav class="navbar navbar-default" id="mainNav">
                            <div class="navbar-header">
                                <button type="button" class="navbar-toggle collapsed" data-toggle="collapse" data-target="#navbar" aria-expanded="false" aria-controls="navbar">
                                    <span class="sr-only">Toggle navigation</span>
                                    <span class="icon-bar"></span>
                                    <span class="icon-bar"></span>
                                    <span class="icon-bar"></span>
                                </button>
                                <div class="logo">
                                    <a class="navbar-brand js-scroll-trigger logo-header" href="#">
                                        <img src="images/logo_barriga.png" alt="Barriga Cheia" class="logo-img" style="max-height:70px;max-width:120px;width:auto;height:auto;display:inline-block;">
                                    </a>
                                </div>
                            </div>
                            <div id="navbar" class="navbar-collapse collapse">
                                <ul class="nav navbar-nav navbar-right">
                                    <li class="active"><a href="#banner">Inicio</a></li>
                                    <li><a href="#about">Sobre</a></li>
                                    <li><a href="#our_team">Equipa</a></li>
                                    <li><a href="#gallery">Galeria</a></li>
                                    <li><a href="#reservation-form">Reservas</a></li>
                                    <li><a href="#footer">Contacto</a></li>
                                </ul>
                            </div>
                            <!-- end nav-collapse -->
                        </nav>
                        <!-- end navbar -->
                    </div>
                </div>
                <!-- end row -->
            </div>
            <!-- end container-fluid -->
        </header>
        <!-- end header -->
    </div>
	<!-- end site-header -->

	<!-- start banner -->
    <div id="banner" class="banner full-screen-mode parallax">
        <div class="container pr">
            <div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
                <div class="banner-static">
                    <div class="banner-text">
                        <div class="banner-cell">
                            <h1>Janta connosco no   <span class="typer" id="some-id" data-delay="200" data-delim=":" data-words="Barriga Cheia" data-colors="red"></span><span class="cursor" data-cursorDisplay="_" data-owner="some-id"></span></h1>
                            <h2>Traz apetite! Aqui ninguém sai com fome. </h2>
                            <p>Rodízio à vontade, com qualidade que enche a barriga… e o coração.</p>
                            <!-- Botão de reserva no banner -->
                            <a href="#reservation-form" class="table-btn hvr-underline-from-center">FAÇA A SUA RESERVA</a>
                            <a href="#about">
                                <div class="mouse"></div>
                            </a>
                        </div>
                        <!-- end banner-cell -->
                    </div>
                    <!-- end banner-text -->
                </div>
                <!-- end banner-static -->
            </div>
            <!-- end col -->
        </div>
        <!-- end container -->
    </div>
    <!-- end banner -->

    <!-- start about -->
    <div id="about" class="about-main pad-top-100 pad-bottom-100">
        <div class="container">
            <div class="row">
                <div class="col-lg-6 col-md-6 col-sm-12 col-xs-12">
                    <div class="wow fadeIn" data-wow-duration="1s" data-wow-delay="0.1s">
                        <h2 class="block-title"> Sobre Nós </h2>
                        <h3>COMEÇOU, SIMPLESMENTE, ASSIM...</h3>
                        <p> O Barriga Cheia nasceu da paixão pela boa comida, partilhada entre amigos e familiares. Acreditamos que uma refeição não é apenas o que está no prato, mas também o ambiente, as histórias e os sorrisos à volta da mesa. </p>

                        <p> Começámos com a ideia simples de oferecer um rodízio autêntico, com carnes suculentas, acompanhamentos caseiros e um atendimento acolhedor. O sucesso veio naturalmente — pela qualidade, pela generosidade e pela forma como recebemos cada cliente: como parte da família. </p>

                        <p> Hoje, continuamos fiéis às nossas origens, mas sempre com vontade de surpreender. Porque para nós, encher a barriga é só o começo... o resto são memórias. </p>
                    </div>
                </div>
                <!-- end col -->
                <div class="col-lg-6 col-md-6 col-sm-12 col-xs-12">
                    <div class="wow fadeIn" data-wow-duration="1s" data-wow-delay="0.1s">
                        <div class="about-images">
                            <img class="about-main" src="images/about-main.jpg" alt="About Main Image">
                            <img class="about-inset" src="images/about-inset.jpg" alt="About Inset Image">
                        </div>
                    </div>
                </div>
                <!-- end col -->
            </div>
            <!-- end row -->
        </div>
        <!-- end container -->
    </div>
    <!-- end about -->

    <!-- start special-menu -->
    <div class="special-menu pad-top-100 parallax">
        <div class="container">
            <div class="row">
                <div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
                    <div class="wow fadeIn" data-wow-duration="1s" data-wow-delay="0.1s">
                        <h2 class="block-title color-white text-center"> Destaques do Rodízio </h2>
                        <h5 class="title-caption text-center"> Hoje o destaque vai para o nosso rodízio especial, com cortes selecionados, grelhados no ponto certo e servidos à vontade. Acompanha com os nossos acompanhamentos caseiros e termina com uma sobremesa por nossa conta! </h5>
                    </div>
                    <div class="special-box">
                        <div id="owl-demo">
                            <div class="item item-type-zoom">
                                <a href="#" class="item-hover">
                                    <div class="item-info">
                                        <div class="headline">
                                            Salmão Grelhado
                                            <div class="line"></div>
                                        </div>
                                    </div>
                                </a>
                                <div class="item-img">
                                    <img src="images/special-menu-1.jpg" alt="sp-menu">
                                </div>
                            </div>
                            <div class="item item-type-zoom">
                                <a href="#" class="item-hover">
                                    <div class="item-info">
                                        <div class="headline">
                                            Pizza Italiana
                                            <div class="line"></div>
                                        </div>
                                    </div>
                                </a>
                                <div class="item-img">
                                    <img src="images/special-menu-2.jpg" alt="sp-menu">
                                </div>
                            </div>
                            <div class="item item-type-zoom">
                                <a href="#" class="item-hover">
                                    <div class="item-info">
                                        <div class="headline">
                                            Rolo de Vegetais
                                            <div class="line"></div>
                                        </div>
                                    </div>
                                </a>
                                <div class="item-img">
                                    <img src="images/special-menu-3.jpg" alt="sp-menu">
                                </div>
                            </div>
                            <div class="item item-type-zoom">
                                <a href="#" class="item-hover">
                                    <div class="item-info">
                                        <div class="headline">
                                            Salmão Grelhado
                                            <div class="line"></div>
                                        </div>
                                    </div>
                                </a>
                                <div class="item-img">
                                    <img src="images/special-menu-1.jpg" alt="sp-menu">
                                </div>
                            </div>
                            <div class="item item-type-zoom">
                                <a href="#" class="item-hover">
                                    <div class="item-info">
                                        <div class="headline">
                                            Pizza Italiana
                                            <div class="line"></div>
                                        </div>
                                    </div>
                                </a>
                                <div class="item-img">
                                    <img src="images/special-menu-2.jpg" alt="sp-menu">
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- end special-box -->
                </div>
                <!-- end col -->
            </div>
            <!-- end row -->
        </div>
        <!-- end container -->
    </div>
    <!-- end special-menu -->

    <!-- start team-main -->
    <div id="our_team" class="team-main pad-top-100 pad-bottom-100 parallax">
        <div class="container">
            <div class="row">
                <div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
                    <div class="wow fadeIn" data-wow-duration="1s" data-wow-delay="0.1s">
                        <h2 class="block-title text-center">
						Nossa Equipa 	
					</h2>
                        <p class="title-caption text-center">Na cozinha, no salão ou nos bastidores — a equipa do Barriga Cheia trabalha todos os dias com paixão e dedicação para te proporcionar uma experiência inesquecível.
                            Somos mais do que colegas: somos uma família unida pelo amor à boa comida e ao bem receber. 
                        </p>
                    </div>
                    <div class="team-box">
                        <div class="row">
                            <div class="col-md-4 col-sm-6">
                                <div class="sf-team" style="text-align: center;">
                                    <div class="thumb">
                                        <a href="#"><img src="images/staff-01.jpg" alt=""></a>
                                    </div>
                                    <div class="text-col">
                                        <h3>Ricardo Massadas</h3>
                                        <p>Chef proprietário do Barriga Cheia, Ricardo Massadas traz mais de 20 anos de experiência na gastronomia portuguesa. Especialista em pratos tradicionais com toque moderno, dedica-se a criar experiências culinárias únicas que celebram os sabores autênticos de Portugal.</p>
                                        <ul class="team-social">
                                            <li><a href="https://www.facebook.com/ricardomassadas/"><i class="fa fa-facebook" aria-hidden="true"></i></a></li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            <!-- end col -->
                            <div class="col-md-4 col-sm-6">
                                <div class="sf-team" style="text-align: center;">
                                    <div class="thumb">
                                        <a href="#"><img src="images/staff-02.jpg" alt=""></a>
                                    </div>
                                    <div class="text-col">
                                        <h3>João Fernandes</h3>
                                        <p>Subchefe de cozinha, João Fernandes é apaixonado pela arte culinária e apoia o Chef Ricardo na criação de pratos inovadores. Com atenção ao detalhe e dedicação, garante que cada refeição seja preparada com excelência.</p>
                                    </div>
                                </div>
                            </div>
                            <!-- end col -->
                            <div class="col-md-4 col-sm-6">
                                <div class="sf-team" style="text-align: center;">
                                    <div class="thumb">
                                        <a href="#"><img src="images/staff-03.jpg" alt=""></a>
                                    </div>
                                    <div class="text-col">
                                        <h3>Sandra Torrado</h3>
                                        <p>Co-proprietária e responsável pela gestão do Barriga Cheia, Sandra Massadas garante que cada cliente seja recebido com o calor e hospitalidade portuguesa. Com vasta experiência em gestão hoteleira, dedica-se a criar um ambiente acolhedor onde cada refeição se torna uma experiência memorável.</p>
                                        <ul class="team-social">
                                            <li><a href="https://www.facebook.com/sandra.torrado.754"><i class="fa fa-facebook" aria-hidden="true"></i></a></li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            <!-- end col -->
                        </div>
                        <!-- end row -->
                    </div>
                    <!-- end team-box -->

                </div>
                <!-- end col -->
            </div>
            <!-- end row -->
        </div>
        <!-- end container -->
    </div>
    <!-- end team-main -->

    <!-- start gallery-main -->
    <div id="gallery" class="gallery-main pad-top-100 pad-bottom-100">
        <div class="container">
            <div class="row">
                <div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
                    <div class="wow fadeIn" data-wow-duration="1s" data-wow-delay="0.1s">
                        <h2 class="block-title text-center">
						Nossa Galeria	
					</h2>
                        <p class="title-caption text-center">Aqui, os olhos também comem!
                            Explora alguns dos nossos momentos favoritos: pratos irresistíveis, ambientes acolhedores e muitos sorrisos à mesa. 
                        </p>
                    </div>
                    <div class="gal-container clearfix">
                        <div class="col-md-8 col-sm-12 co-xs-12 gal-item">
                            <div class="box">
                                <a href="#" data-toggle="modal" data-target="#1">
                                    <img src="images/gallery_01.jpg" alt="" />
                                </a>
                                <div class="modal fade" id="1" tabindex="-1" role="dialog">
                                    <div class="modal-dialog" role="document">
                                        <div class="modal-content">
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
                                            <div class="modal-body">
                                                <img src="images/gallery_01.jpg" alt="" />
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 col-sm-6 co-xs-12 gal-item">
                            <div class="box">
                                <a href="#" data-toggle="modal" data-target="#2">
                                    <img src="images/gallery_02.jpg" alt="" />
                                </a>
                                <div class="modal fade" id="2" tabindex="-1" role="dialog">
                                    <div class="modal-dialog" role="document">
                                        <div class="modal-content">
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
                                            <div class="modal-body">
                                                <img src="images/gallery_02.jpg" alt="" />
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 col-sm-6 co-xs-12 gal-item">
                            <div class="box">
                                <a href="#" data-toggle="modal" data-target="#3">
                                    <img src="images/gallery_03.jpg" alt="" />
                                </a>
                                <div class="modal fade" id="3" tabindex="-1" role="dialog">
                                    <div class="modal-dialog" role="document">
                                        <div class="modal-content">
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
                                            <div class="modal-body">
                                                <img src="images/gallery_03.jpg" alt="" />
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 col-sm-6 co-xs-12 gal-item">
                            <div class="box">
                                <a href="#" data-toggle="modal" data-target="#4">
                                    <img src="images/gallery_04.jpg" alt="" />
                                </a>
                                <div class="modal fade" id="4" tabindex="-1" role="dialog">
                                    <div class="modal-dialog" role="document">
                                        <div class="modal-content">
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
                                            <div class="modal-body">
                                                <img src="images/gallery_04.jpg" alt="" />
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 col-sm-6 co-xs-12 gal-item">
                            <div class="box">
                                <a href="#" data-toggle="modal" data-target="#5">
                                    <img src="images/gallery_05.jpg" alt="" />
                                </a>
                                <div class="modal fade" id="5" tabindex="-1" role="dialog">
                                    <div class="modal-dialog" role="document">
                                        <div class="modal-content">
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
                                            <div class="modal-body">
                                                <img src="images/gallery_05.jpg" alt="" />
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 col-sm-6 co-xs-12 gal-item">
                            <div class="box">
                                <a href="#" data-toggle="modal" data-target="#9">
                                    <img src="images/gallery_06.jpg" alt="" />
                                </a>
                                <div class="modal fade" id="9" tabindex="-1" role="dialog">
                                    <div class="modal-dialog" role="document">
                                        <div class="modal-content">
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
                                            <div class="modal-body">
                                                <img src="images/gallery_06.jpg" alt="" />
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-8 col-sm-12 co-xs-12 gal-item">
                            <div class="box">
                                <a href="#" data-toggle="modal" data-target="#10">
                                    <img src="images/gallery_07.jpg" alt="" />
                                </a>
                                <div class="modal fade" id="10" tabindex="-1" role="dialog">
                                    <div class="modal-dialog" role="document">
                                        <div class="modal-content">
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
                                            <div class="modal-body">
                                                <img src="images/gallery_07.jpg" alt="" />
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 col-sm-6 co-xs-12 gal-item">
                            <div class="box">
                                <a href="#" data-toggle="modal" data-target="#11">
                                    <img src="images/gallery_08.jpg" alt="" />
                                </a>
                                <div class="modal fade" id="11" tabindex="-1" role="dialog">
                                    <div class="modal-dialog" role="document">
                                        <div class="modal-content">
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
                                            <div class="modal-body">
                                                <img src="images/gallery_08.jpg" alt="" />
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 col-sm-6 co-xs-12 gal-item">
                            <div class="box">
                                <a href="#" data-toggle="modal" data-target="#12">
                                    <img src="images/gallery_09.jpg" alt="" />
                                </a>
                                <div class="modal fade" id="12" tabindex="-1" role="dialog">
                                    <div class="modal-dialog" role="document">
                                        <div class="modal-content">
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
                                            <div class="modal-body">
                                                <img src="images/gallery_09.jpg" alt="" />
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 col-sm-6 co-xs-12 gal-item">
                            <div class="box">
                                <a href="#" data-toggle="modal" data-target="#13">
                                    <img src="images/gallery_10.jpg" alt="" />
                                </a>
                                <div class="modal fade" id="13" tabindex="-1" role="dialog">
                                    <div class="modal-dialog" role="document">
                                        <div class="modal-content">
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
                                            <div class="modal-body">
                                                <img src="images/gallery_10.jpg" alt="" />
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- end gal-container -->
                </div>
                <!-- end col -->
            </div>
            <!-- end row -->
        </div>
        <!-- end container -->
    </div>
    <!-- end gallery-main -->

    <!-- start reservations-main -->
    <div class="container">
        <div class="row">
            <div class="form-reservations-box">
                <div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
                    <div class="wow fadeIn" data-wow-duration="1s" data-wow-delay="0.1s">
                        <h2 class="block-title text-center">
                            Reservas
                        </h2>
                    </div>
                    <h4 class="form-title text-center">FORMULÁRIO DE RESERVA</h4>
                    <h5 class="form-title text-center">PREENCHA TODOS OS CAMPOS OBRIGATÓRIOS*</h5>

                    <?php if (isset($_GET['reserva_sucesso'])): ?>
                        <div id="mensagem-sucesso" class="alert alert-success" style="text-align: center; font-weight: bold; margin-bottom: 20px; padding: 15px; border-radius: 5px; background-color: #d4edda; border: 1px solid #c3e6cb; color: #155724;">
                            ✅ <strong>Reserva realizada com sucesso!</strong><br>
                            Aguarde a confirmação por telefone.
                        </div>
                    <?php endif; ?>

                    <div id="form-message" style="display: none;"></div>

                    <div id="reservation-form-container">
                    <form id="reservation-form" method="post" action="processar_reserva.php" class="reservations-box">
                        <div class="col-lg-6 col-md-6 col-sm-6 col-xs-12">
                            <div class="form-box">
                                <input type="text" name="nome" id="nome" placeholder="Nome*" required>
                            </div>
                        </div>
                        <div class="col-lg-6 col-md-6 col-sm-6 col-xs-12">
                            <div class="form-box">
                                <input type="number" name="telefone" id="telefone" placeholder="telefone*" class="form-control" value="<?= htmlspecialchars($telefone) ?>" required title="O telefone deve ter 9 números">
                            </div>
                        </div>
                        <div class="col-lg-6 col-md-6 col-sm-6 col-xs-12">
                            <div class="form-box">
                                <input type="email" name="email" id="email" placeholder="E-mail*" required>
                            </div>
                        </div>
                        <div class="col-lg-6 col-md-6 col-sm-6 col-xs-12">
                            <div class="form-box">
                                <input type="number" name="n_pessoas" id="n_pessoas" placeholder="Número de pessoas*" min="1" max="276" required>
                            </div>
                        </div>
                        <div class="col-lg-6 col-md-6 col-sm-6 col-xs-12">
                            <div class="form-box" style="display: flex; gap: 10px; align-items: center;">
                                <input type="text" name="data" id="data" placeholder="Data*" required style="flex:1;">
                                <select id="hora" name="hora" required style="flex:1;" disabled>
                                    <option value="">Escolhe a hora*</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-lg-6 col-md-6 col-sm-6 col-xs-12">
                            <div class="form-box">
                                <input type="text" name="nif" id="nif" placeholder="NIF*" required pattern="\d{9}" maxlength="9" minlength="9" title="O NIF deve ter exatamente 9 dígitos.">
                            </div>
                        </div>
                        <div class="col-lg-6 col-md-6 col-sm-6 col-xs-12">
                            <div class="form-box">
                                <select name="evento" id="evento" class="selectpicker" required>
                                    <option value="">Tipo de Evento*</option>
                                    <option value="casual">Casual</option>
                                    <option value="batizados">Batizados</option>
                                    <option value="aniversarios">Aniversários</option>
                                    <option value="empresa">Empresa</option>
                                    <option value="casamentos">Casamentos</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
                            <div class="form-box">
                                <textarea name="observacoes" id="observacoes" placeholder="Observações (opcional)" style="width:100%; resize:vertical;"></textarea>
                            </div>
                        </div>
                        <div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
                            <div class="reserve-book-btn text-center">
                                <button class="hvr-underline-from-center" type="submit" id="submit-btn">
                                    <span id="btn-text">RESERVAR</span>
                                    <span id="btn-loading" style="display:none;">
                                        <i class="fa fa-spinner fa-spin"></i> Processando...
                                    </span>
                                </button>
                            </div>
                        </div>
                    </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- end reservations-main -->

    <script>
    // Definir data mínima como hoje e bloquear dias lotados
    flatpickr("#data", {
        "locale": "pt",
        dateFormat: "d-m-Y",
        minDate: "today",
        disable: [
            function(date) {
                // Ativa só sábado (6) e domingo (0)
                return (date.getDay() !== 0 && date.getDay() !== 6);
            }
        ],
        onDayCreate: function(dObj, dStr, fp, dayElem) {
            const date = dayElem.dateObj;
            if (date.getDay() !== 0 && date.getDay() !== 6) {
                dayElem.style.background = "#eee";
                dayElem.style.color = "#aaa";
            }
        }
    });

    // Desativar dias lotados e datas com eventos especiais no calendário
    Promise.all([
      fetch('barriga-cheia/api/dias_lotados.php').then(resp => resp.json()),
      fetch('barriga-cheia/api/datas_eventos_especiais.php').then(resp => resp.json())
    ])
    .then(function([diasLotados, datasEventosEspeciais]) {
      flatpickr("#data", {
        "locale": "pt",
        dateFormat: "d-m-Y",
        minDate: "today",
        disable: [
          function(date) {
            // Ativa só sábado (6) e domingo (0)
            if (date.getDay() !== 0 && date.getDay() !== 6) return true;
            // Corrigir timezone para garantir que não há desfasamento
            const localDate = new Date(date.getTime() - date.getTimezoneOffset() * 60000);
            const yyyy_mm_dd = localDate.toISOString().split('T')[0];
            // Bloquear dias lotados OU datas com eventos especiais
            return diasLotados.includes(yyyy_mm_dd) || datasEventosEspeciais.includes(yyyy_mm_dd);
          }
        ],
        onDayCreate: function(dObj, dStr, fp, dayElem) {
          const date = dayElem.dateObj;
          const localDate = new Date(date.getTime() - date.getTimezoneOffset() * 60000);
          const yyyy_mm_dd = localDate.toISOString().split('T')[0];
          if (datasEventosEspeciais.includes(yyyy_mm_dd)) {
            dayElem.style.background = "#dc3545";
            dayElem.style.color = "#fff";
            dayElem.title = "Evento especial marcado";
          } else if (diasLotados.includes(yyyy_mm_dd)) {
            dayElem.style.background = "#f7b731";
            dayElem.style.color = "#fff";
            dayElem.title = "Dia lotado";
          } else if (date.getDay() !== 0 && date.getDay() !== 6) {
            dayElem.style.background = "#eee";
            dayElem.style.color = "#aaa";
          }
        },
        onChange: function(selectedDates, dateStr, instance) {
          if (selectedDates.length > 0) {
            const date = selectedDates[0];
            const localDate = new Date(date.getTime() - date.getTimezoneOffset() * 60000);
            const yyyy_mm_dd = localDate.toISOString().split('T')[0];
            verificarEventosEspeciais(yyyy_mm_dd);
          }
        }
      });
    });
      
        // Função para verificar eventos especiais
    function verificarEventosEspeciais(data) {
      if (!data) return;
      
      fetch('barriga-cheia/api/eventos_especiais.php?data=' + encodeURIComponent(data))
        .then(resp => resp.json())
        .then(data => {
          const eventoSelect = document.getElementById('evento');
          
          if (data.tem_evento_especial) {
            // Bloquear completamente a data se há evento especial
            document.getElementById('data').value = '';
            document.getElementById('hora').disabled = true;
            document.getElementById('hora').innerHTML = '<option value="">Escolhe a hora*</option>';
            // Resetar evento para casual
            if (eventoSelect) {
              eventoSelect.value = '';
            }
          } else if (data.tem_qualquer_reserva) {
            // REMOVER COMPLETAMENTE eventos especiais se há reservas no dia
            if (eventoSelect) {
              // Limpar e recriar apenas com casual
              eventoSelect.innerHTML = `
                <option value="">Tipo de Evento*</option>
                <option value="casual">Casual</option>
              `;
              
              // Forçar seleção para casual se não estiver selecionado
              if (eventoSelect.value && eventoSelect.value !== 'casual') {
                eventoSelect.value = '';
              }
            }
          } else {
            // Se não há reservas, restaurar todos os eventos
            if (eventoSelect) {
              // Verificar se já tem todas as opções
              const opcoesAtuais = eventoSelect.querySelectorAll('option');
              const temTodosEventos = opcoesAtuais.length >= 6; // Tipo de Evento + 5 opções
              
              if (!temTodosEventos) {
                // Restaurar opções removidas
                eventoSelect.innerHTML = `
                  <option value="">Tipo de Evento*</option>
                  <option value="casual">Casual</option>
                  <option value="batizados">Batizados</option>
                  <option value="aniversarios">Aniversários</option>
                  <option value="empresa">Empresa</option>
                  <option value="casamentos">Casamentos</option>
                `;
              }
            }
          }
        })
        .catch(error => {
          console.error('Erro ao verificar eventos especiais:', error);
        });
    }

    // Validação simplificada do formulário
    const form = document.getElementById('reservation-form');
    form.addEventListener('submit', function(e) {
        const telefone = document.getElementById('telefone').value.trim();
        const nif = document.getElementById('nif').value.trim();
        const email = document.getElementById('email').value.trim();
        const data = document.getElementById('data').value;
        let erro = '';
        if (!/^\d{9}$/.test(telefone)) {
            erro = 'O telefone deve ter exatamente 9 dígitos.';
        } else if (!/^\d{9}$/.test(nif)) {
            erro = 'O NIF deve ter exatamente 9 dígitos.';
        } else if (!email.includes('@')) {
            erro = 'O email deve conter "@".';
        }
        if (erro) {
            alert(erro);
            e.preventDefault();
            return false;
        }
    });

    // Preencher horários válidos quando a data for selecionada
    const dataInput = document.getElementById('data');
    const horaSelect = document.getElementById('hora');
    function gerarOpcoesHora(diaSemana, dataSelecionada) {
      let opcoes = [];
      let agora = new Date();
      let hojeStr = agora.toISOString().slice(0,10);
      let isHoje = false;
      if (dataSelecionada) {
        // dataSelecionada pode estar em formato dd-mm-yyyy
        let partes = dataSelecionada.split('-');
        let dataISO = partes.length === 3 ? `${partes[2]}-${partes[1]}-${partes[0]}` : dataSelecionada;
        isHoje = dataISO === hojeStr;
      }
      if (diaSemana === 6) { // Sábado: 19:30 - 00:00
        let h = 19, m = 30;
        while (h < 24) {
          let hora = (h < 10 ? '0' : '') + h + ':' + (m === 0 ? '00' : '30');
          if (!isHoje || (isHoje && (h > agora.getHours() || (h === agora.getHours() && m >= (agora.getMinutes() < 30 ? 0 : 30))))) {
            opcoes.push(hora);
          }
          m += 30;
          if (m === 60) { h++; m = 0; }
        }
      } else if (diaSemana === 0) { // Domingo: 12:00 - 17:00
        let h = 12, m = 0;
        while (h < 17 || (h === 17 && m === 0)) {
          let hora = (h < 10 ? '0' : '') + h + ':' + (m === 0 ? '00' : '30');
          if (!isHoje || (isHoje && (h > agora.getHours() || (h === agora.getHours() && m >= (agora.getMinutes() < 30 ? 0 : 30))))) {
            opcoes.push(hora);
          }
          m += 30;
          if (m === 60) { h++; m = 0; }
        }
      }
      return opcoes;
    }
    dataInput.addEventListener('change', function() {
      if (dataInput.value) {
        horaSelect.disabled = false;
        horaSelect.innerHTML = '<option value="">Escolhe a hora*</option>';
        const data = new Date(dataInput.value.split('-').reverse().join('-'));
        const diaSemana = data.getDay();
        const opcoes = gerarOpcoesHora(diaSemana, dataInput.value);
        opcoes.forEach(function(hora) {
          horaSelect.innerHTML += `<option value="${hora}">${hora}</option>`;
        });
      } else {
        horaSelect.disabled = true;
        horaSelect.innerHTML = '<option value="">Escolhe a hora*</option>';
      }
    });

    // Mostrar loading ao submeter o formulário
    document.getElementById('reservation-form').addEventListener('submit', function(e) {
        var submitBtn = document.getElementById('submit-btn');
        var btnText = document.getElementById('btn-text');
        var btnLoading = document.getElementById('btn-loading');
        var horaSelect = document.getElementById('hora');

        // Mostrar loading
        submitBtn.disabled = true;
        btnText.style.display = 'none';
        btnLoading.style.display = 'inline';
        
        // Permitir que o formulário seja submetido normalmente
        // O processar_reserva.php irá redirecionar para reservas.php
    });

    // Ajustar inputs para só aceitar números
    const telefoneInput = document.getElementById('telefone');
    const nifInput = document.getElementById('nif');
    [telefoneInput, nifInput].forEach(function(input) {
        input.addEventListener('input', function() {
            this.value = this.value.replace(/[^\d]/g, '');
        });
    });

    document.getElementById("telefone").addEventListener("input", function () {
      if (this.value.length > 9) {
        this.value = this.value.slice(0, 9);
      }
    });

    // Remover mensagem de sucesso quando a página é atualizada ou quando se navega
    if (window.location.search.includes('reserva_sucesso=1')) {
        // Remover o parâmetro da URL sem recarregar a página
        const url = new URL(window.location);
        url.searchParams.delete('reserva_sucesso');
        window.history.replaceState({}, document.title, url.pathname);
        
        // Fazer scroll suave para o formulário
        const formulario = document.getElementById('reservation-form');
        if (formulario) {
            formulario.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
        
        // Remover a mensagem após 5 segundos
        const mensagemSucesso = document.getElementById('mensagem-sucesso');
        if (mensagemSucesso) {
            setTimeout(function() {
                mensagemSucesso.style.transition = 'opacity 0.5s';
                mensagemSucesso.style.opacity = '0';
                setTimeout(function() {
                    mensagemSucesso.remove();
                }, 500);
            }, 5000);
        }
    }
    </script>

    <!-- start footer-main -->
    <div id="footer" class="footer-main">
        <div class="footer-box pad-top-70">
            <div class="container">
                <div class="row">
                    <div class="footer-in-main">
                        <div class="footer-logo">
                            <div class="text-center">
                                <img src="images/logo_barriga.png" alt="" class="logo-img" style="max-height:70px;max-width:120px;width:auto;height:auto;display:inline-block;" />
                            </div>\
                        </div>
                        <div class="col-lg-3 col-md-3 col-sm-6 col-xs-12">
                            <div class="footer-box-a">
                                <h3>Sobre Nós</h3>
                                <p>Hoje, continuamos fiéis às nossas origens, mas sempre com vontade de surpreender. Porque para nós, encher a barriga é só o começo... o resto são memórias.</p>
                                <ul class="socials-box footer-socials pull-left">
                                    <li>
                                        <a href="https://www.facebook.com/p/BARRIGA-CHEIA-100053805776324/?locale=pt_PT">
                                            <div class="social-circle-border"><i class="fa  fa-facebook"></i></div>
                                        </a>
                                    </li>
                                </ul>

                            </div>
                            <!-- end footer-box-a -->
                        </div>
                        <!-- end col -->
                        <!-- end col -->
                        <div class="col-lg-3 col-md-3 col-sm-6 col-xs-12">
                            <div class="footer-box-c">
                                <h3>Contacte-nos</h3>
                                <p>
                                    <i class="fa fa-map-signs" aria-hidden="true"></i>
                                    <span>R. Porto da Moita 28, 3750-352 Barrô, Portugal</span>
                                </p>
                                <p>
                                    <i class="fa fa-mobile" aria-hidden="true"></i>
                                    <span>
									+351 913 603 231
								</span>
                                </p>
                                <p>
                                    <i class="fa fa-envelope" aria-hidden="true"></i>
                                    <span><a href="#">barrigacheia5@gmail.com</a></span>
                                </p>
                            </div>
                            <!-- end footer-box-c -->
                        </div>
                        <!-- end col -->
                        <div class="col-lg-3 col-md-3 col-sm-6 col-xs-12">
                            <div class="footer-box-d">
                                <h3>Horários</h3>

                                <ul>
                                    <li>
                                        <p>Sábado </p>
                                        <span> 19:30 - 00:00</span>
                                    </li>
                                    <li>
                                        <p>Domingo </p>
                                        <span>  12:00 - 17:00</span>
                                    </li>
                                </ul>
                            </div>
                            <!-- end footer-box-d -->
                        </div>
                        <!-- end col -->
                    </div>
                    <!-- end footer-in-main -->
                </div>
                <!-- end row -->
            </div>
            <!-- end container -->
            <div id="copyright" class="copyright-main">
                <div class="container">
                    <div class="row">
                        <div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
                <h6 class="copy-title">Copyright &copy; 2025 Barriga Cheia. Todos os direitos reservados. Desenvolvido por Filipe Ramalho</h6>

                        </div>
                    </div>
                    <!-- end row -->
                </div>
                <!-- end container -->
            </div>
            <!-- end copyright-main -->
        </div>
        <!-- end footer-box -->
    </div>
    <!-- end footer-main -->

    <a href="#" class="scrollup" style="display: none;">Scroll</a>

    <!-- ALL JS FILES -->
    <script src="js/all.js"></script>
    <script src="js/bootstrap.min.js"></script>
    <!-- ALL PLUGINS -->
    <script src="js/custom.js"></script>
</body>

</html>