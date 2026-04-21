<?php
    include 'config.php';
    session_start();

    // page redirect
    $usermail = "";
    $usermail = $_SESSION['usermail'] ?? "";
    if(!$usermail) {
        header("location: index.php");
        exit();
    }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="./css/home.css">
    <title>HARUNASPACE HOTEL</title>
    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-MrcW6ZMFYlzcLA8Nl+NtUVF0sA7MsXsP1UyJoMp4YLEuNSfAP+JcXn/tWtIaxVXM" crossorigin="anonymous"></script>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css" integrity="sha512-xh6O/CkQoPOWDdYTDqeRdPCVd1SpvCA9XXcUnZS2FmJNp1coAFzvtCN9BmamE+4aHK8yyUHUSCcJHgXloTyT2A==" crossorigin="anonymous" referrerpolicy="no-referrer"/>
</head>

<body>
    <!-- NAVIGATION BAR -->
    <nav>
        <div class="logo">
            <img class="harunaspacelogo" src="./image/harunaspacelogo.png" alt="logo">
            <p>HARUNASPACE</p>
        </div>
        <ul>
            <li><a href="#firstsection">Home</a></li>
            <li><a href="#secondsection">Rooms</a></li>
            <li><a href="#thirdsection">Facilities</a></li>
            <li><a href="#contactus">Contact Us</a></li>
            <li><a href="./logout.php"><button class="btn btn-danger btn-sm"><i class="fas fa-sign-out-alt"></i> Logout</button></a></li>
        </ul>
    </nav>

    <!-- CAROUSEL SECTION -->
    <section id="firstsection" class="carousel slide carousel_section" data-bs-ride="carousel">
        <div class="carousel-inner">
            <div class="carousel-item active">
                <img class="carousel-image" src="./image/hotel1.jpg" alt="Hotel Image 1">
            </div>
            <div class="carousel-item">
                <img class="carousel-image" src="./image/hotel2.jpg" alt="Hotel Image 2">
            </div>
            <div class="carousel-item">
                <img class="carousel-image" src="./image/hotel3.jpg" alt="Hotel Image 3">
            </div>
            <div class="carousel-item">
                <img class="carousel-image" src="./image/hotel4.jpg" alt="Hotel Image 4">
            </div>

            <!-- Welcome Message -->
            <div class="welcomeline">
                <h1 class="welcometag">Welcome to HARUNASPACE HOTEL</h1>
                <p class="welcome-subtitle">Experience Luxury and Comfort</p>
            </div>
        </div>
    </section>

    <!-- ROOMS SECTION -->
    <section id="secondsection"> 
        <img src="./image/homeanimatebg.svg" alt="Background">
        <div class="ourroom">
            <h1 class="head">≼ Our Rooms ≽</h1>
            <div class="roomselect">
                <!-- Room 1 - Superior Room -->
                <div class="roombox">
                    <div class="hotelphoto h1"></div>
                    <div class="roomdata">
                        <h2>Superior Room</h2>
                        <div class="services">
                            <i class="fa-solid fa-wifi" title="WiFi"></i>
                            <i class="fa-solid fa-burger" title="Food Service"></i>
                            <i class="fa-solid fa-spa" title="Spa"></i>
                            <i class="fa-solid fa-dumbbell" title="Gym"></i>
                            <i class="fa-solid fa-person-swimming" title="Swimming Pool"></i>
                        </div>
                        <p class="room-description">Spacious rooms with premium amenities and stunning views</p>
                        <a href="./booking/reservation.php?room=Superior Room" class="bookbtn">
                            <i class="fas fa-book"></i> Reserve Now
                        </a>
                    </div>
                </div>

                <!-- Room 2 - Deluxe Room -->
                <div class="roombox">
                    <div class="hotelphoto h2"></div>
                    <div class="roomdata">
                        <h2>Deluxe Room</h2>
                        <div class="services">
                            <i class="fa-solid fa-wifi" title="WiFi"></i>
                            <i class="fa-solid fa-burger" title="Food Service"></i>
                            <i class="fa-solid fa-spa" title="Spa"></i>
                            <i class="fa-solid fa-dumbbell" title="Gym"></i>
                        </div>
                        <p class="room-description">Elegant and comfortable rooms perfect for a luxurious stay</p>
                        <a href="./booking/reservation.php?room=Deluxe Room" class="bookbtn">
                            <i class="fas fa-book"></i> Reserve Now
                        </a>
                    </div>
                </div>

                <!-- Room 3 - Guest House -->
                <div class="roombox">
                    <div class="hotelphoto h3"></div>
                    <div class="roomdata">
                        <h2>Guest House</h2>
                        <div class="services">
                            <i class="fa-solid fa-wifi" title="WiFi"></i>
                            <i class="fa-solid fa-burger" title="Food Service"></i>
                            <i class="fa-solid fa-spa" title="Spa"></i>
                        </div>
                        <p class="room-description">Cozy and welcoming rooms ideal for families</p>
                        <a href="./booking/reservation.php?room=Guest House" class="bookbtn">
                            <i class="fas fa-book"></i> Reserve Now
                        </a>
                    </div>
                </div>

                <!-- Room 4 - Single Room -->
                <div class="roombox">
                    <div class="hotelphoto h4"></div>
                    <div class="roomdata">
                        <h2>Single Room</h2>
                        <div class="services">
                            <i class="fa-solid fa-wifi" title="WiFi"></i>
                            <i class="fa-solid fa-burger" title="Food Service"></i>
                        </div>
                        <p class="room-description">Intimate and affordable rooms for solo travelers</p>
                        <a href="./booking/reservation.php?room=Single Room" class="bookbtn">
                            <i class="fas fa-book"></i> Reserve Now
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FACILITIES SECTION -->
    <section id="thirdsection">
        <h1 class="head">≼ Facilities ≽</h1>
        <div class="facility">
            <div class="box">
                <i class="fas fa-water"></i>
                <h2>Swimming Pool</h2>
            </div>
            <div class="box">
                <i class="fas fa-spa"></i>
                <h2>Spa & Wellness</h2>
            </div>
            <div class="box">
                <i class="fas fa-utensils"></i>
                <h2>24/7 Restaurant</h2>
            </div>
            <div class="box">
                <i class="fas fa-dumbbell"></i>
                <h2>24/7 Gym</h2>
            </div>
            <div class="box">
                <i class="fas fa-helicopter"></i>
                <h2>Heli Service</h2>
            </div>
        </div>
    </section>

    <!-- CONTACT SECTION -->
    <section id="contactus">
        <div class="contact-content">
            <h2>Get in Touch</h2>
            <p><i class="fas fa-phone"></i> Phone: 254705688995</p>
            <p><i class="fas fa-envelope"></i> Email: kimutaiaron791@gmail.com</p>
            <div class="social">
                <a href="#" class="social-icon" title="Instagram"><i class="fa-brands fa-instagram"></i></a>
                <a href="#" class="social-icon" title="Facebook"><i class="fa-brands fa-facebook"></i></a>
                <a href="mailto:info@harunaspace.com" class="social-icon" title="Email"><i class="fa-solid fa-envelope"></i></a>
            </div>
        </div>
        <div class="createdby">
            <h5>&copy; 2026 HARUNASPACE HOTEL. All Rights Reserved.</h5>
            <p>Created by @AARONKIMUTAI</p>
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>