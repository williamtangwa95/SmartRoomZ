<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LodgeDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('hotel')->count() > 0) {
            return;
        }

        DB::table('hotel')->insert([
            [
                'hotelID' => 1,
                'hotelRegNo' => 'STATE HOOD LODGE/001',
                'name' => 'State Hood Lodge',
                'address' => 'Kihonda, Mazimbu road, Morogoro',
                'phone' => '+255621462229',
                'email' => 'skydevelopers100@gmail.com',
                'website' => 'www.statehoodlodge.co.tz',
                'stars' => 5,
                'checkintime' => '11:00:00',
                'checkouttime' => '10:00:00',
                'OperationHours' => '24/7',
                'property_type' => 'Lodge',
                'status' => 'Active',
            ],
        ]);

        DB::table('role')->insertOrIgnore([
            ['roleID' => 1, 'rolename' => 'Owner'],
            ['roleID' => 2, 'rolename' => 'Manager'],
            ['roleID' => 3, 'rolename' => 'Receptionist'],
            ['roleID' => 4, 'rolename' => 'Others'],
            ['roleID' => 5, 'rolename' => 'Super Admin'],
        ]);

        DB::table('staff')->insert([
            [
                'staffID' => 1, 'firstname' => 'Alex', 'lastname' => 'Kasele', 'gender' => 'Male',
                'position' => 'Manager', 'salary' => '150000.00', 'dateofbirth' => '1995-07-08',
                'phonenumber' => '0718917408', 'status' => 'Active', 'email' => 'kasele@gmail.com',
                'hiredate' => '2023-11-28', 'password' => '827ccb0eea8a706c4c34a16891f84e7b',
                'profilepicture' => 'NULL', 'roleID' => 2, 'hotelID' => 1,
            ],
            [
                'staffID' => 2, 'firstname' => 'William', 'lastname' => 'Tangwa', 'gender' => 'Male',
                'position' => 'Boss', 'salary' => '150000.00', 'dateofbirth' => '1995-07-02',
                'phonenumber' => '0678429492', 'status' => 'Active', 'email' => 'williamtangwa95@gmail.com',
                'hiredate' => '2023-12-04', 'password' => '827ccb0eea8a706c4c34a16891f84e7b',
                'profilepicture' => 'd07e36360b46e945e029ac88120e3912.jpeg', 'roleID' => 1, 'hotelID' => 1,
            ],
            [
                'staffID' => 3, 'firstname' => 'Grace', 'lastname' => 'Juma', 'gender' => 'Female',
                'position' => 'Reception', 'salary' => '250000.00', 'dateofbirth' => '1997-11-29',
                'phonenumber' => '0627820275', 'status' => 'Active', 'email' => 'gracejuma@gmail.com',
                'hiredate' => '2021-03-05', 'password' => '827ccb0eea8a706c4c34a16891f84e7b',
                'profilepicture' => '67ddd57acc3c5dc135fa77372031be46.jpeg', 'roleID' => 3, 'hotelID' => 1,
            ],
            [
                'staffID' => 4, 'firstname' => 'Samson', 'lastname' => 'Mbangula', 'gender' => 'Male',
                'position' => 'Chiefcooker', 'salary' => '270000.00', 'dateofbirth' => '1998-12-18',
                'phonenumber' => '0788900900', 'status' => 'Inactive', 'email' => 'samsonmbangula@gmail.com',
                'hiredate' => '2019-12-12', 'password' => '9827553eac4f560fa82f0222cf3e900a',
                'profilepicture' => 'NULL', 'roleID' => 4, 'hotelID' => 1,
            ],
            [
                'staffID' => 10, 'firstname' => 'Jully', 'lastname' => 'Mwamwenda', 'gender' => 'Female',
                'position' => 'Cashier', 'salary' => '199500.00', 'dateofbirth' => '1980-05-13',
                'phonenumber' => '0677123123', 'status' => 'Active', 'email' => 'jully@gmail.com',
                'hiredate' => '2024-05-13', 'password' => '75ecc5344e92da2320e89bebd9da9629',
                'profilepicture' => 'NULL', 'roleID' => 3, 'hotelID' => 1,
            ],
            [
                'staffID' => 11, 'firstname' => 'Athanac', 'lastname' => 'Galus', 'gender' => 'Male',
                'position' => 'Gardener', 'salary' => '290000.00', 'dateofbirth' => '1998-05-23',
                'phonenumber' => '0718223388', 'status' => 'Active', 'email' => 'agalus@gmail.com',
                'hiredate' => '2024-01-07', 'password' => '97da3a206eef13baad52a114bc1bc30b',
                'profilepicture' => 'NULL', 'roleID' => 4, 'hotelID' => 1,
            ],
            [
                'staffID' => 12, 'firstname' => 'Lilian', 'lastname' => 'Mwandibwa', 'gender' => 'Female',
                'position' => 'Accountant', 'salary' => '190000.00', 'dateofbirth' => '1996-05-23',
                'phonenumber' => '0718700700', 'status' => 'Inactive', 'email' => 'lilianmwandi7@gmail.com',
                'hiredate' => '2022-12-25', 'password' => '2904bd088297ec1aadea41d334499b2d',
                'profilepicture' => 'NULL', 'roleID' => 4, 'hotelID' => 1,
            ],
            [
                'staffID' => 13, 'firstname' => 'Super', 'lastname' => 'Admin', 'gender' => 'Male',
                'position' => 'Super Admin', 'salary' => '0.00', 'dateofbirth' => '1990-01-01',
                'phonenumber' => '0700000000', 'status' => 'Active', 'email' => 'superadmin@smartroomz.com',
                'hiredate' => '2024-01-01', 'password' => '5f4dcc3b5aa765d61d8327deb882cf99',
                'profilepicture' => 'NULL', 'roleID' => 5, 'hotelID' => null,
            ],
        ]);

        DB::table('roomtype')->insert([
            [
                'roomtypeID' => 11, 'name' => 'Executive', 'description' => 'Special room with better atmosphere',
                'pricepernight' => '30000', 'pricepernightForeigner' => '12', 'capacity' => 1,
            ],
            [
                'roomtypeID' => 12, 'name' => 'Junior', 'description' => 'Quality room with better atmosphere.',
                'pricepernight' => '20000', 'pricepernightForeigner' => '8', 'capacity' => 1,
            ],
        ]);

        DB::table('room')->insert([
            ['roomID' => 45, 'roomnumber' => 'Default', 'status' => 'Active', 'hotelID' => 1, 'roomtypeID' => 11],
            ['roomID' => 46, 'roomnumber' => 'Default', 'status' => 'Active', 'hotelID' => 1, 'roomtypeID' => 12],
            ['roomID' => 47, 'roomnumber' => '11', 'status' => 'Active', 'hotelID' => 1, 'roomtypeID' => 11],
            ['roomID' => 48, 'roomnumber' => '72', 'status' => 'Active', 'hotelID' => 1, 'roomtypeID' => 11],
            ['roomID' => 49, 'roomnumber' => '63', 'status' => 'Active', 'hotelID' => 1, 'roomtypeID' => 11],
            ['roomID' => 50, 'roomnumber' => '24', 'status' => 'Active', 'hotelID' => 1, 'roomtypeID' => 11],
            ['roomID' => 51, 'roomnumber' => '95', 'status' => 'Active', 'hotelID' => 1, 'roomtypeID' => 11],
            ['roomID' => 52, 'roomnumber' => '86', 'status' => 'Active', 'hotelID' => 1, 'roomtypeID' => 12],
            ['roomID' => 53, 'roomnumber' => '19', 'status' => 'Active', 'hotelID' => 1, 'roomtypeID' => 12],
            ['roomID' => 54, 'roomnumber' => '68', 'status' => 'Active', 'hotelID' => 1, 'roomtypeID' => 12],
        ]);

        DB::table('guest')->insert([
            ['guestID' => 149, 'firstname' => 'William', 'lastname' => 'Jonathan', 'dateofbirth' => '1997-05-17', 'title' => 'Mr.', 'country' => 'Tanzania, United Republic of', 'address' => 'Chamwino', 'phone' => '0621462229', 'email' => 'williamtangwa95@gmail.com', 'guestDate' => '2024-05-17 21:58:23', 'adult_count' => 1, 'children_count' => 0, 'gender' => 'Male'],
            ['guestID' => 150, 'firstname' => 'Grace', 'lastname' => 'Tangwa', 'dateofbirth' => '1997-05-17', 'title' => 'Miss.', 'country' => 'Tanzania, United Republic of', 'address' => 'Chamwno', 'phone' => '0677880099', 'email' => 'grace@gmail.com', 'guestDate' => '2024-05-17 22:05:40', 'adult_count' => 1, 'children_count' => 0, 'gender' => 'Female'],
            ['guestID' => 151, 'firstname' => 'Zuhura', 'lastname' => 'Tebe', 'dateofbirth' => '2001-05-20', 'title' => 'Miss.', 'country' => 'Tanzania, United Republic of', 'address' => 'Chamwino', 'phone' => '0621462222', 'email' => 'zjuma@gmail.com', 'guestDate' => '2024-05-20 11:34:19', 'adult_count' => 1, 'children_count' => 0, 'gender' => 'Female'],
            ['guestID' => 152, 'firstname' => 'William', 'lastname' => 'Jonathan', 'dateofbirth' => '1997-05-17', 'title' => 'Mr.', 'country' => 'Tanzania, United Republic of', 'address' => 'Chamwino', 'phone' => '0621462229', 'email' => 'williamtangwa95@gmail.com', 'guestDate' => '2024-05-20 11:35:42', 'adult_count' => 2, 'children_count' => 0, 'gender' => 'Male'],
            ['guestID' => 153, 'firstname' => 'Alex', 'lastname' => 'Kasele', 'dateofbirth' => '1995-07-08', 'title' => 'Mr.', 'country' => 'Tanzania, United Republic of', 'address' => 'Chamwino', 'phone' => '0718917408', 'email' => 'Kaselebration368@gmail.com', 'guestDate' => '2024-05-20 11:53:53', 'adult_count' => 1, 'children_count' => 0, 'gender' => 'Male'],
            ['guestID' => 154, 'firstname' => 'Joseph', 'lastname' => 'Mzese', 'dateofbirth' => '1991-05-20', 'title' => 'pas.', 'country' => 'Tanzania, United Republic of', 'address' => 'Morogoro', 'phone' => '0714090088', 'email' => 'joaephmzese@gmail.com', 'guestDate' => '2024-05-20 13:17:19', 'adult_count' => 1, 'children_count' => 0, 'gender' => 'Male'],
            ['guestID' => 155, 'firstname' => 'Aneth', 'lastname' => 'Barua', 'dateofbirth' => null, 'title' => 'Miss.', 'country' => 'Tanzania, United Republic of', 'address' => 'Mafiga, Morogoro', 'phone' => '0712112233', 'email' => 'aneth@gmail.com', 'guestDate' => '2024-05-21 16:33:05', 'adult_count' => 2, 'children_count' => 0, 'gender' => 'Female'],
            ['guestID' => 156, 'firstname' => 'William', 'lastname' => 'Jonathan', 'dateofbirth' => '1997-05-17', 'title' => 'Mr.', 'country' => 'Tanzania, United Republic of', 'address' => 'Chamwino', 'phone' => '0621462229', 'email' => 'williamtangwa95@gmail.com', 'guestDate' => '2024-05-21 16:43:44', 'adult_count' => 1, 'children_count' => 0, 'gender' => 'Male'],
            ['guestID' => 157, 'firstname' => 'William', 'lastname' => 'Jonathan', 'dateofbirth' => '1997-05-17', 'title' => 'Mr.', 'country' => 'Tanzania, United Republic of', 'address' => 'Chamwino', 'phone' => '0621462229', 'email' => 'williamtangwa95@gmail.com', 'guestDate' => '2024-05-21 17:28:41', 'adult_count' => 1, 'children_count' => 0, 'gender' => 'Male'],
            ['guestID' => 158, 'firstname' => 'William', 'lastname' => 'Jonathan', 'dateofbirth' => '1997-05-17', 'title' => 'Mr.', 'country' => 'Tanzania, United Republic of', 'address' => 'Chamwino', 'phone' => '0621462229', 'email' => 'williamtangwa95@gmail.com', 'guestDate' => '2024-05-21 18:43:37', 'adult_count' => 1, 'children_count' => 0, 'gender' => 'Male'],
            ['guestID' => 159, 'firstname' => 'Joseph', 'lastname' => 'Jonathan', 'dateofbirth' => '1999-05-21', 'title' => 'Mr.', 'country' => 'Tanzania, United Republic of', 'address' => 'mwanza', 'phone' => '0621462229', 'email' => 'js@gmail.com', 'guestDate' => '2024-05-21 18:48:32', 'adult_count' => 1, 'children_count' => 0, 'gender' => 'Male'],
            ['guestID' => 160, 'firstname' => 'Zuhura', 'lastname' => 'Tebe', 'dateofbirth' => '2001-05-20', 'title' => 'Miss.', 'country' => 'Tanzania, United Republic of', 'address' => 'Chamwino', 'phone' => '0621462222', 'email' => 'zjuma@gmail.com', 'guestDate' => '2024-05-21 18:53:30', 'adult_count' => 2, 'children_count' => 1, 'gender' => 'Female'],
            ['guestID' => 161, 'firstname' => 'Grace', 'lastname' => 'Tangwa', 'dateofbirth' => '1997-05-17', 'title' => 'Miss.', 'country' => 'Tanzania, United Republic of', 'address' => 'Chamwno', 'phone' => '0677880099', 'email' => 'grace@gmail.com', 'guestDate' => '2024-05-22 10:04:05', 'adult_count' => 1, 'children_count' => 0, 'gender' => 'Female'],
            ['guestID' => 162, 'firstname' => 'Lilian', 'lastname' => 'Mwandibwa', 'dateofbirth' => '1996-07-01', 'title' => 'Mrs.', 'country' => 'Tanzania, United Republic of', 'address' => 'Chamwino', 'phone' => '0712113344', 'email' => 'lilianmwandi7@gmail.com', 'guestDate' => '2024-05-22 14:20:15', 'adult_count' => 1, 'children_count' => 0, 'gender' => 'Female'],
            ['guestID' => 163, 'firstname' => 'Neema', 'lastname' => 'Lameck', 'dateofbirth' => '1995-05-22', 'title' => 'Miss.', 'country' => 'Tanzania, United Republic of', 'address' => 'Bukoba', 'phone' => '0766100100', 'email' => 'neemalameck@gmail.com', 'guestDate' => '2024-05-22 16:12:15', 'adult_count' => 2, 'children_count' => 0, 'gender' => 'Female'],
            ['guestID' => 164, 'firstname' => 'Ally', 'lastname' => 'Ally', 'dateofbirth' => '1990-05-02', 'title' => 'Mr.', 'country' => 'Tanzania, United Republic of', 'address' => 'Kasanga', 'phone' => '0718112233', 'email' => 'allysalim@gmail.com', 'guestDate' => '2024-05-22 17:18:12', 'adult_count' => 2, 'children_count' => 0, 'gender' => 'Male'],
            ['guestID' => 165, 'firstname' => 'William', 'lastname' => 'Tangwa', 'dateofbirth' => '1997-05-23', 'title' => 'Mr.', 'country' => 'Tanzania, United Republic of', 'address' => 'Chamwino', 'phone' => '0621462229', 'email' => 'williamtangwa95@gmail.com', 'guestDate' => '2024-05-23 10:26:17', 'adult_count' => 2, 'children_count' => 0, 'gender' => 'Male'],
            ['guestID' => 166, 'firstname' => 'William', 'lastname' => 'Tangwa', 'dateofbirth' => '1997-05-23', 'title' => 'Mr.', 'country' => 'Tanzania, United Republic of', 'address' => 'Chamwino', 'phone' => '0621462229', 'email' => 'williamtangwa95@gmail.com', 'guestDate' => '2024-05-23 11:37:50', 'adult_count' => 1, 'children_count' => 0, 'gender' => 'Male'],
            ['guestID' => 167, 'firstname' => 'Cloudy', 'lastname' => 'Mloka', 'dateofbirth' => '1981-05-23', 'title' => 'pas.', 'country' => 'Tanzania, United Republic of', 'address' => 'Doma Kihondo', 'phone' => '0621462233', 'email' => 'cmloka@gmail.com', 'guestDate' => '2024-05-23 11:47:39', 'adult_count' => 1, 'children_count' => 0, 'gender' => 'Male'],
            ['guestID' => 168, 'firstname' => 'William', 'lastname' => 'Tangwa', 'dateofbirth' => '1997-05-23', 'title' => 'Mr.', 'country' => 'Tanzania, United Republic of', 'address' => 'Chamwino', 'phone' => '0621462229', 'email' => 'williamtangwa95@gmail.com', 'guestDate' => '2024-05-23 11:49:49', 'adult_count' => 1, 'children_count' => 0, 'gender' => 'Male'],
            ['guestID' => 169, 'firstname' => 'Grace', 'lastname' => 'Tangwa', 'dateofbirth' => '1997-05-17', 'title' => 'Miss.', 'country' => 'Tanzania, United Republic of', 'address' => 'Chamwno', 'phone' => '0677880099', 'email' => 'grace@gmail.com', 'guestDate' => '2024-05-23 18:25:03', 'adult_count' => 1, 'children_count' => 0, 'gender' => 'Female'],
        ]);

        DB::table('booking')->insert([
            ['bookingID' => 148, 'checkindate' => '2024-05-18 11:00:00', 'checkoutdate' => '2024-05-19 10:00:00', 'bookingdays' => 1, 'totalprice' => '20000.00', 'bookingstatus' => 'confirm', 'roomID' => 53, 'guestID' => 149],
            ['bookingID' => 149, 'checkindate' => '2024-05-17 11:00:00', 'checkoutdate' => '2024-05-18 10:00:00', 'bookingdays' => 1, 'totalprice' => '30000.00', 'bookingstatus' => 'confirm', 'roomID' => 47, 'guestID' => 150],
            ['bookingID' => 150, 'checkindate' => '2024-05-20 11:00:00', 'checkoutdate' => '2024-05-21 10:00:00', 'bookingdays' => 1, 'totalprice' => '20000.00', 'bookingstatus' => 'confirm', 'roomID' => 53, 'guestID' => 151],
            ['bookingID' => 151, 'checkindate' => '2024-05-20 11:00:00', 'checkoutdate' => '2024-05-21 10:00:00', 'bookingdays' => 1, 'totalprice' => '20000.00', 'bookingstatus' => 'confirm', 'roomID' => 54, 'guestID' => 152],
            ['bookingID' => 152, 'checkindate' => '2024-05-21 11:00:00', 'checkoutdate' => '2024-05-22 10:00:00', 'bookingdays' => 1, 'totalprice' => '30000.00', 'bookingstatus' => 'confirm', 'roomID' => 47, 'guestID' => 153],
            ['bookingID' => 153, 'checkindate' => '2024-05-21 11:00:00', 'checkoutdate' => '2024-05-24 10:00:00', 'bookingdays' => 3, 'totalprice' => '90000.00', 'bookingstatus' => 'confirm', 'roomID' => 50, 'guestID' => 154],
            ['bookingID' => 154, 'checkindate' => '2024-05-21 11:00:00', 'checkoutdate' => '2024-05-22 10:00:00', 'bookingdays' => 1, 'totalprice' => '20000.00', 'bookingstatus' => 'confirm', 'roomID' => 53, 'guestID' => 155],
            ['bookingID' => 155, 'checkindate' => '2024-05-21 11:00:00', 'checkoutdate' => '2024-05-22 10:00:00', 'bookingdays' => 1, 'totalprice' => '30000.00', 'bookingstatus' => 'confirm', 'roomID' => 49, 'guestID' => 156],
            ['bookingID' => 156, 'checkindate' => '2024-05-21 11:00:00', 'checkoutdate' => '2024-05-22 10:00:00', 'bookingdays' => 1, 'totalprice' => '30000.00', 'bookingstatus' => 'confirm', 'roomID' => 48, 'guestID' => 157],
            ['bookingID' => 157, 'checkindate' => '2024-05-21 11:00:00', 'checkoutdate' => '2024-05-22 10:00:00', 'bookingdays' => 1, 'totalprice' => '20000.00', 'bookingstatus' => 'cancel', 'roomID' => 46, 'guestID' => 158],
            ['bookingID' => 158, 'checkindate' => '2024-05-22 11:00:00', 'checkoutdate' => '2024-05-23 10:00:00', 'bookingdays' => 1, 'totalprice' => '20000.00', 'bookingstatus' => 'confirm', 'roomID' => 53, 'guestID' => 159],
            ['bookingID' => 159, 'checkindate' => '2024-05-21 11:00:00', 'checkoutdate' => '2024-05-22 10:00:00', 'bookingdays' => 1, 'totalprice' => '20000.00', 'bookingstatus' => 'confirm', 'roomID' => 54, 'guestID' => 160],
            ['bookingID' => 160, 'checkindate' => '2024-05-22 11:00:00', 'checkoutdate' => '2024-05-23 10:00:00', 'bookingdays' => 1, 'totalprice' => '30000.00', 'bookingstatus' => 'confirm', 'roomID' => 47, 'guestID' => 161],
            ['bookingID' => 161, 'checkindate' => '2024-05-22 11:00:00', 'checkoutdate' => '2024-05-23 10:00:00', 'bookingdays' => 1, 'totalprice' => '20000.00', 'bookingstatus' => 'confirm', 'roomID' => 54, 'guestID' => 162],
            ['bookingID' => 162, 'checkindate' => '2024-05-22 11:00:00', 'checkoutdate' => '2024-05-23 10:00:00', 'bookingdays' => 1, 'totalprice' => '20000.00', 'bookingstatus' => 'confirm', 'roomID' => 52, 'guestID' => 163],
            ['bookingID' => 163, 'checkindate' => '2024-05-25 11:00:00', 'checkoutdate' => '2024-05-31 10:00:00', 'bookingdays' => 6, 'totalprice' => '120000.00', 'bookingstatus' => 'confirm', 'roomID' => 53, 'guestID' => 164],
            ['bookingID' => 164, 'checkindate' => '2024-05-23 11:00:00', 'checkoutdate' => '2024-05-24 10:00:00', 'bookingdays' => 1, 'totalprice' => '20000.00', 'bookingstatus' => 'confirm', 'roomID' => 53, 'guestID' => 165],
            ['bookingID' => 165, 'checkindate' => '2024-05-23 11:00:00', 'checkoutdate' => '2024-05-25 10:00:00', 'bookingdays' => 2, 'totalprice' => '40000.00', 'bookingstatus' => 'confirm', 'roomID' => 54, 'guestID' => 166],
            ['bookingID' => 166, 'checkindate' => '2024-05-24 11:00:00', 'checkoutdate' => '2024-05-25 10:00:00', 'bookingdays' => 1, 'totalprice' => '20000.00', 'bookingstatus' => 'confirm', 'roomID' => 53, 'guestID' => 167],
            ['bookingID' => 167, 'checkindate' => '2024-05-23 11:00:00', 'checkoutdate' => '2024-05-25 10:00:00', 'bookingdays' => 2, 'totalprice' => '40000.00', 'bookingstatus' => 'cancel', 'roomID' => 46, 'guestID' => 168],
            ['bookingID' => 168, 'checkindate' => '2024-05-25 11:00:00', 'checkoutdate' => '2024-05-26 10:00:00', 'bookingdays' => 1, 'totalprice' => '20000.00', 'bookingstatus' => 'cancel', 'roomID' => 46, 'guestID' => 169],
        ]);

        DB::table('payment')->insert([
            ['paymentID' => 145, 'amount' => '20000.00', 'paymentDate' => '2024-05-17 22:02:52', 'paymentMethod' => 'Cash', 'paymentstatus' => 'Paid', 'bookingID' => 148, 'staffID' => 3],
            ['paymentID' => 146, 'amount' => '30000.00', 'paymentDate' => '2024-05-17 22:06:02', 'paymentMethod' => 'Cash', 'paymentstatus' => 'Paid', 'bookingID' => 149, 'staffID' => 3],
            ['paymentID' => 147, 'amount' => '20000.00', 'paymentDate' => '2024-05-20 11:34:45', 'paymentMethod' => 'Cash', 'paymentstatus' => 'Paid', 'bookingID' => 150, 'staffID' => 3],
            ['paymentID' => 148, 'amount' => '20000.00', 'paymentDate' => '2024-05-20 11:36:00', 'paymentMethod' => 'Bank', 'paymentstatus' => 'Paid', 'bookingID' => 151, 'staffID' => 3],
            ['paymentID' => 149, 'amount' => '30000.00', 'paymentDate' => '2024-05-20 11:54:11', 'paymentMethod' => 'Multiple', 'paymentstatus' => 'Paid', 'bookingID' => 152, 'staffID' => 3],
            ['paymentID' => 150, 'amount' => '90000.00', 'paymentDate' => '2024-05-20 13:17:40', 'paymentMethod' => 'Multiple', 'paymentstatus' => 'Paid', 'bookingID' => 153, 'staffID' => 3],
            ['paymentID' => 151, 'amount' => '20000.00', 'paymentDate' => '2024-05-21 16:33:22', 'paymentMethod' => 'Cash', 'paymentstatus' => 'Paid', 'bookingID' => 154, 'staffID' => 3],
            ['paymentID' => 152, 'amount' => '30000.00', 'paymentDate' => '2024-05-21 16:44:08', 'paymentMethod' => 'Multiple', 'paymentstatus' => 'Paid', 'bookingID' => 155, 'staffID' => 3],
            ['paymentID' => 153, 'amount' => '30000.00', 'paymentDate' => '2024-05-21 17:29:11', 'paymentMethod' => 'Multiple', 'paymentstatus' => 'Paid', 'bookingID' => 156, 'staffID' => 3],
            ['paymentID' => 154, 'amount' => '20000.00', 'paymentDate' => '2024-05-21 19:03:17', 'paymentMethod' => 'Cash', 'paymentstatus' => 'Paid', 'bookingID' => 159, 'staffID' => 3],
            ['paymentID' => 155, 'amount' => '20000.00', 'paymentDate' => '2024-05-22 10:02:50', 'paymentMethod' => 'Cash', 'paymentstatus' => 'Paid', 'bookingID' => 158, 'staffID' => 1],
            ['paymentID' => 156, 'amount' => '30000.00', 'paymentDate' => '2024-05-22 10:04:25', 'paymentMethod' => 'Multiple', 'paymentstatus' => 'Advance', 'bookingID' => 160, 'staffID' => 1],
            ['paymentID' => 157, 'amount' => '20000.00', 'paymentDate' => '2024-05-22 14:20:36', 'paymentMethod' => 'Cash', 'paymentstatus' => 'Paid', 'bookingID' => 161, 'staffID' => 3],
            ['paymentID' => 158, 'amount' => '20000.00', 'paymentDate' => '2024-05-22 16:12:37', 'paymentMethod' => 'Cash', 'paymentstatus' => 'Paid', 'bookingID' => 162, 'staffID' => 3],
            ['paymentID' => 159, 'amount' => '120000.00', 'paymentDate' => '2024-05-22 18:36:17', 'paymentMethod' => 'Cash', 'paymentstatus' => 'Paid', 'bookingID' => 163, 'staffID' => 3],
            ['paymentID' => 160, 'amount' => '20000.00', 'paymentDate' => '2024-05-23 11:26:08', 'paymentMethod' => 'Cash', 'paymentstatus' => 'Paid', 'bookingID' => 164, 'staffID' => 1],
            ['paymentID' => 161, 'amount' => '40000.00', 'paymentDate' => '2024-05-23 11:38:53', 'paymentMethod' => 'Cash', 'paymentstatus' => 'Paid', 'bookingID' => 165, 'staffID' => 1],
            ['paymentID' => 162, 'amount' => '20000.00', 'paymentDate' => '2024-05-23 11:48:08', 'paymentMethod' => 'Cash', 'paymentstatus' => 'Paid', 'bookingID' => 166, 'staffID' => 1],
        ]);

        DB::table('advance')->insert([
            ['advID' => 200, 'adv_Amount' => '20000.00', 'Adv_Remain' => '0', 'Adv_Date' => '2024-05-17 22:03:23', 'Adv_PayMethod' => 'Cash', 'Adv_Remarks' => 'Full payment paid', 'Adv_Status' => 'Full', 'paymentID' => 145],
            ['advID' => 201, 'adv_Amount' => '30000.00', 'Adv_Remain' => '0', 'Adv_Date' => '2024-05-17 22:06:13', 'Adv_PayMethod' => 'Cash', 'Adv_Remarks' => 'Full payment paid', 'Adv_Status' => 'Full', 'paymentID' => 146],
            ['advID' => 202, 'adv_Amount' => '20000.00', 'Adv_Remain' => '0', 'Adv_Date' => '2024-05-20 11:34:55', 'Adv_PayMethod' => 'Cash', 'Adv_Remarks' => 'Full payment paid', 'Adv_Status' => 'Full', 'paymentID' => 147],
            ['advID' => 203, 'adv_Amount' => '20000.00', 'Adv_Remain' => '0', 'Adv_Date' => '2024-05-20 11:36:13', 'Adv_PayMethod' => 'Bank', 'Adv_Remarks' => 'Full payment paid', 'Adv_Status' => 'Full', 'paymentID' => 148],
            ['advID' => 204, 'adv_Amount' => '20000', 'Adv_Remain' => '10000', 'Adv_Date' => '2024-05-20 11:54:50', 'Adv_PayMethod' => 'Cash', 'Adv_Remarks' => 'Malipo ya awamu ya kwanza', 'Adv_Status' => 'Advance', 'paymentID' => 149],
            ['advID' => 205, 'adv_Amount' => '10000', 'Adv_Remain' => '0', 'Adv_Date' => '2024-05-20 11:56:00', 'Adv_PayMethod' => 'Cash', 'Adv_Remarks' => 'end', 'Adv_Status' => 'Full', 'paymentID' => 149],
            ['advID' => 206, 'adv_Amount' => '50000', 'Adv_Remain' => '40000', 'Adv_Date' => '2024-05-20 13:18:17', 'Adv_PayMethod' => 'Cash', 'Adv_Remarks' => 'Malipo ya kwanza', 'Adv_Status' => 'Advance', 'paymentID' => 150],
            ['advID' => 207, 'adv_Amount' => '20000', 'Adv_Remain' => '20000', 'Adv_Date' => '2024-05-20 13:18:45', 'Adv_PayMethod' => 'Cash', 'Adv_Remarks' => 'Malipo ya pili', 'Adv_Status' => 'Advance', 'paymentID' => 150],
            ['advID' => 208, 'adv_Amount' => '20000', 'Adv_Remain' => '0', 'Adv_Date' => '2024-05-20 13:19:40', 'Adv_PayMethod' => 'Tigo Pesa', 'Adv_Remarks' => 'Maliza malipo', 'Adv_Status' => 'Full', 'paymentID' => 150],
            ['advID' => 209, 'adv_Amount' => '20000.00', 'Adv_Remain' => '0', 'Adv_Date' => '2024-05-21 16:33:41', 'Adv_PayMethod' => 'Cash', 'Adv_Remarks' => 'Full payment paid', 'Adv_Status' => 'Full', 'paymentID' => 151],
            ['advID' => 210, 'adv_Amount' => '15000', 'Adv_Remain' => '15000', 'Adv_Date' => '2024-05-21 16:44:34', 'Adv_PayMethod' => 'Cash', 'Adv_Remarks' => 'Malipo ya kwanza', 'Adv_Status' => 'Advance', 'paymentID' => 152],
            ['advID' => 211, 'adv_Amount' => '15000', 'Adv_Remain' => '0', 'Adv_Date' => '2024-05-21 17:19:19', 'Adv_PayMethod' => 'Bank', 'Adv_Remarks' => 'Malipo ya kumalizia', 'Adv_Status' => 'Full', 'paymentID' => 152],
            ['advID' => 212, 'adv_Amount' => '25000', 'Adv_Remain' => '5000', 'Adv_Date' => '2024-05-21 17:29:33', 'Adv_PayMethod' => 'Cash', 'Adv_Remarks' => 'Malipo', 'Adv_Status' => 'Advance', 'paymentID' => 153],
            ['advID' => 213, 'adv_Amount' => '5000', 'Adv_Remain' => '0', 'Adv_Date' => '2024-05-21 18:01:50', 'Adv_PayMethod' => 'Cash', 'Adv_Remarks' => 'asasa', 'Adv_Status' => 'Full', 'paymentID' => 153],
            ['advID' => 214, 'adv_Amount' => '20000.00', 'Adv_Remain' => '0', 'Adv_Date' => '2024-05-21 19:06:20', 'Adv_PayMethod' => 'Cash', 'Adv_Remarks' => 'Full payment paid', 'Adv_Status' => 'Full', 'paymentID' => 154],
            ['advID' => 215, 'adv_Amount' => '20000.00', 'Adv_Remain' => '0', 'Adv_Date' => '2024-05-22 10:02:59', 'Adv_PayMethod' => 'Cash', 'Adv_Remarks' => 'Full payment paid', 'Adv_Status' => 'Full', 'paymentID' => 155],
            ['advID' => 216, 'adv_Amount' => '20000', 'Adv_Remain' => '10000', 'Adv_Date' => '2024-05-22 10:04:49', 'Adv_PayMethod' => 'Cash', 'Adv_Remarks' => 'Kwanza', 'Adv_Status' => 'Advance', 'paymentID' => 156],
            ['advID' => 217, 'adv_Amount' => '20000.00', 'Adv_Remain' => '0', 'Adv_Date' => '2024-05-22 14:20:53', 'Adv_PayMethod' => 'Cash', 'Adv_Remarks' => 'Full payment paid', 'Adv_Status' => 'Full', 'paymentID' => 157],
            ['advID' => 218, 'adv_Amount' => '20000.00', 'Adv_Remain' => '0', 'Adv_Date' => '2024-05-22 16:12:45', 'Adv_PayMethod' => 'Cash', 'Adv_Remarks' => 'Full payment paid', 'Adv_Status' => 'Full', 'paymentID' => 158],
            ['advID' => 219, 'adv_Amount' => '120000.00', 'Adv_Remain' => '0', 'Adv_Date' => '2024-05-22 18:36:28', 'Adv_PayMethod' => 'Cash', 'Adv_Remarks' => 'Full payment paid', 'Adv_Status' => 'Full', 'paymentID' => 159],
            ['advID' => 220, 'adv_Amount' => '20000.00', 'Adv_Remain' => '0', 'Adv_Date' => '2024-05-23 11:27:32', 'Adv_PayMethod' => 'Cash', 'Adv_Remarks' => 'Full payment paid', 'Adv_Status' => 'Full', 'paymentID' => 160],
            ['advID' => 221, 'adv_Amount' => '20000.00', 'Adv_Remain' => '0', 'Adv_Date' => '2024-05-23 11:48:22', 'Adv_PayMethod' => 'Cash', 'Adv_Remarks' => 'Full payment paid', 'Adv_Status' => 'Full', 'paymentID' => 162],
            ['advID' => 222, 'adv_Amount' => '40000.00', 'Adv_Remain' => '0', 'Adv_Date' => '2024-05-23 13:08:01', 'Adv_PayMethod' => 'Cash', 'Adv_Remarks' => 'Full payment paid', 'Adv_Status' => 'Full', 'paymentID' => 161],
        ]);

        DB::table('cashreceive')->insert([
            ['r_id' => 1, 'amount' => '0', 'staff_ID' => 2, 'received_date' => '2024-05-20 15:17:28', 'comments' => 'Null', 'status' => 'Not approved'],
            ['r_id' => 2, 'amount' => '140000', 'staff_ID' => 3, 'received_date' => '2024-05-20 15:18:26', 'comments' => 'Null', 'status' => 'Not approved'],
            ['r_id' => 3, 'amount' => '140000', 'staff_ID' => 3, 'received_date' => '2024-05-20 15:20:11', 'comments' => 'Null', 'status' => 'Not approved'],
            ['r_id' => 4, 'amount' => '40000', 'staff_ID' => 1, 'received_date' => '2024-05-22 10:07:25', 'comments' => 'Null', 'status' => 'Not approved'],
        ]);

        DB::table('subscription')->insert([
            ['id' => 1, 'email' => 'williamtangwa95@gmail.com', 'date_created' => '2024-05-23', 'time_created' => '00:00:00'],
        ]);

        DB::table('contact')->insert([
            ['id' => 5, 'fullname' => 'William Tangwa', 'phoneno' => '0678429492', 'email' => 'williamtangwa95@gmail.com', 'cdate' => '2024-02-02', 'approval' => 'Not Allowed'],
            ['id' => 6, 'fullname' => 'william Tangwa', 'phoneno' => '062782027', 'email' => 'williamtangwa95@gmail.com', 'cdate' => '2024-04-19', 'approval' => 'Not Allowed'],
        ]);
    }
}
