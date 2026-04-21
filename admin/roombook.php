<?php
session_start();
include '../config.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css" />
    <script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>
    <link rel="stylesheet" href="./css/roombook.css">
    <title>HARUNASPACE - Admin</title>
</head>

<body>
    <div id="guestdetailpanel">
        <form action="" method="POST" class="guestdetailpanelform">
            <div class="head">
                <h3>RESERVATION</h3>
                <i class="fa-solid fa-circle-xmark" onclick="adduserclose()"></i>
            </div>
            <div class="middle">
                <div class="guestinfo">
                    <h4>Guest information</h4>
                    <input type="text" name="Name" placeholder="Enter Full name" required>
                    <input type="email" name="Email" placeholder="Enter Email" required>

                    <?php
                    $countries = array("Kenya", "Tanzania", "Uganda", "United Kingdom", "United States", "Other"); 
                    ?>

                    <select name="Country" class="selectinput" required>
                        <option value="" selected disabled>Select your country</option>
                        <?php
                            foreach($countries as $value):
                                echo '<option value="'.$value.'">'.$value.'</option>';
                            endforeach;
                        ?>
                    </select>
                    <input type="text" name="Phone" placeholder="Enter Phoneno" required>
                </div>

                <div class="line"></div>

                <div class="reservationinfo">
                    <h4>Reservation information</h4>
                    <select name="RoomType" class="selectinput">
                        <option value="" selected disabled>Type Of Room</option>
                        <option value="Superior Room">SUPERIOR ROOM</option>
                        <option value="Deluxe Room">DELUXE ROOM</option>
                        <option value="Guest House">GUEST HOUSE</option>
                        <option value="Single Room">SINGLE ROOM</option>
                    </select>
                    <select name="Bed" class="selectinput">
                        <option value="" selected disabled>Bedding Type</option>
                        <option value="Single">Single</option>
                        <option value="Double">Double</option>
                    </select>
                    <select name="NoofRoom" class="selectinput">
                        <option value="1">1</option>
                    </select>
                    <select name="Meal" class="selectinput">
                        <option value="Room only">Room only</option>
                        <option value="Breakfast">Breakfast</option>
                        <option value="Full Board">Full Board</option>
                    </select>
                    <div class="datesection">
                        <span>
                            <label for="cin"> Check-In</label>
                            <input name="cin" type="date" required>
                        </span>
                        <span>
                            <label for="cout"> Check-Out</label>
                            <input name="cout" type="date" required>
                        </span>
                    </div>
                    
                    <div class="paymentsection mt-3 p-3 bg-light rounded">
                        <h4 class="mb-3">Manual Pricing (Simulation)</h4>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="small fw-bold">Room Cost (KSH)</label>
                                <input type="number" name="roomtotal" id="roomtotal" placeholder="0" class="form-control" oninput="calcTotal()" required>
                            </div>
                            <div class="col-md-6">
                                <label class="small fw-bold">Meal Cost (KSH)</label>
                                <input type="number" name="mealtotal" id="mealtotal" placeholder="0" class="form-control" oninput="calcTotal()" value="0">
                            </div>
                            <div class="col-md-12 mt-2">
                                <label class="small fw-bold text-primary">Grand Total (KSH)</label>
                                <input type="number" name="totalprice" id="totalprice" placeholder="Total" class="form-control fw-bold border-primary" readonly>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="footer">
                <button class="btn btn-success" name="guestdetailsubmit">Submit Reservation</button>
            </div>
        </form>

        <?php       
            if (isset($_POST['guestdetailsubmit'])) {
                $Name = mysqli_real_escape_string($conn, $_POST['Name']);
                $Email = mysqli_real_escape_string($conn, $_POST['Email']);
                $Country = $_POST['Country'];
                $Phone = $_POST['Phone'];
                $RoomType = $_POST['RoomType'];
                $Bed = $_POST['Bed'];
                $NoofRoom = $_POST['NoofRoom'];
                $Meal = $_POST['Meal'];
                $cin = $_POST['cin'];
                $cout = $_POST['cout'];
                
                // Pricing variables
                $roomtotal = (float)$_POST['roomtotal'];
                $mealtotal = (float)$_POST['mealtotal'];
                $totalprice = $roomtotal + $mealtotal; // Calculate on server side for safety

                if($Name == "" || $Email == "" || $totalprice <= 0){
                    echo "<script>swal({title: 'Fill proper details', icon: 'error'});</script>";
                }
                else{
                    $sta = "NotConfirm";
                    // Using the new columns roomtotal and mealtotal
                    $sql = "INSERT INTO roombook(Name,Email,Country,Phone,RoomType,Bed,NoofRoom,Meal,cin,cout,stat,nodays,roomtotal,mealtotal,totalprice) 
                            VALUES ('$Name','$Email','$Country','$Phone','$RoomType','$Bed','$NoofRoom','$Meal','$cin','$cout','$sta', datediff('$cout','$cin'), '$roomtotal', '$mealtotal', '$totalprice')";
                    
                    if (mysqli_query($conn, $sql)) {
                        echo "<script>swal({title: 'Reservation successful', icon: 'success'}).then(() => { window.location.href='roombook.php'; });</script>";
                    } else {
                        // This will show if the SQL columns are missing
                        echo "<script>swal({title: 'Database Error', text: '".mysqli_real_escape_string($conn, mysqli_error($conn))."', icon: 'error'});</script>";
                    }
                }
            }
        ?>
    </div>

    <div class="searchsection">
        <input type="text" name="search_bar" id="search_bar" placeholder="search..." onkeyup="searchFun()">
        <button class="adduser" id="adduser" onclick="adduseropen()"><i class="fa-solid fa-bookmark"></i> Add</button>
    </div>

    <div class="roombooktable">
        <?php
            $roombooktablesql = "SELECT * FROM roombook ORDER BY id DESC";
            $roombookresult = mysqli_query($conn, $roombooktablesql);
        ?>
        <table class="table table-bordered" id="table-data">
            <thead>
                <tr>
                    <th>Id</th>
                    <th>Name</th>
                    <th>Room</th>
                    <th>Check-In</th>
                    <th>Check-Out</th>
                    <th>Days</th>
                    <th>Amount</th> 
                    <th>Status</th>
                    <th class="action">Action</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($res = mysqli_fetch_array($roombookresult)) { ?>
                <tr>
                    <td><?php echo $res['id'] ?></td>
                    <td><?php echo htmlspecialchars($res['Name']) ?></td>
                    <td><?php echo $res['RoomType'] ?></td>
                    <td><?php echo $res['cin'] ?></td>
                    <td><?php echo $res['cout'] ?></td>
                    <td><?php echo $res['nodays'] ?></td>
                    <td class="fw-bold">KSH <?php echo number_format($res['totalprice'], 2) ?></td> 
                    <td>
                        <span class="badge <?php echo ($res['stat'] == 'Confirm') ? 'bg-success' : 'bg-warning'; ?>">
                            <?php echo $res['stat'] ?>
                        </span>
                    </td>
                    <td class="action">
                        <?php if($res['stat'] != "Confirm") {
                            echo "<a href='roomconfirm.php?id=". $res['id'] ."'><button class='btn btn-success btn-sm'>Confirm</button></a>";
                        } ?>
                        <a href="roombookedit.php?id=<?php echo $res['id'] ?>"><button class="btn btn-primary btn-sm">Edit</button></a>
                        <a href="roombookdelete.php?id=<?php echo $res['id'] ?>"><button class='btn btn-danger btn-sm'>Delete</button></a>
                    </td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>

    <script>
        // Simple script to auto-calculate the total for the user
        function calcTotal() {
            var room = parseFloat(document.getElementById('roomtotal').value) || 0;
            var meal = parseFloat(document.getElementById('mealtotal').value) || 0;
            document.getElementById('totalprice').value = room + meal;
        }
    </script>
</body>
<script src="./javascript/roombook.js"></script>
</html>