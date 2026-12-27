<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Class Info</title>
    <link rel="icon" href="{{ asset('storage/images/icon.png') }}" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-gray-100">
    @include('layouts.navigation')
    <div class="flex justify-center">
        <div class="w-[800px] mx-10 p-6">
            <!-- Back Button -->
            <div class="flex justify-between items-center">
                <a href="{{ route('userClasses.show') }}"
                    class="text-[#59c5c9] transition duration-200 px-4 py-2 rounded-lg hover:bg-[#59c5c9] hover:text-white text-md mb-4 inline-block"><i
                        class="fa-solid fa-arrow-left"></i> Back to Classes
                </a>
            </div>

            <!-- Class Details Card -->
            <div class="bg-white rounded-lg shadow-lg p-6">
                @include('layouts.flash')
                <h1 class="text-3xl font-bold text-gray-800 mb-4">{{ $class->name }}</h1>

                <!-- Details Section -->
                <div class="space-y-4">
                    <p class="text-gray-600 text-lg pb-4 font-bold">Seats: <span
                            class="font-medium text-md">{{ $class->seats }}</span></p>
                    @if ($class->isPremium == true)
                        <p class="text-gray-600 text-lg pb-4 font-bold">Premium: <span
                                class="font-medium text-lg text-[#59c5c9]">yes <i class="fa-solid fa-money-bill"></i></span>
                        </p>
                    @else
                        <p class="text-gray-600 text-lg pb-4 font-bold">Premium: <span
                                class="font-medium text-lg text-[#59c5c9]">Free <i
                                    class="fa-solid fa-face-smile-beam"></i></span></p>
                    @endif
                    <p class="text-gray-600 text-lg pb-4 font-bold">Coach: <span
                            class="font-medium text-md text-gray-400"> {{ $class->coach->name }}</span>
                    </p>
                    <div class="flex justify-between pt-4 border-t-2 border-zinc-700 mt-2">
                        <p class="text-gray-600 font-bold">Start: <span
                                class="font-medium text-[#4ed8dc]">{{ $class->start }}</span>
                        </p>
                        <p class="text-gray-600 font-bold">End: <span
                                class="font-medium text-[#4ed8dc]">{{ $class->end }}</span>
                        </p>
                    </div>
                </div>

            </div>
        </div>
        <div class="w-[400px]">
            <div class="pt-10">
                <h1 class="text-3xl font-bold mb-4">Courses</h1>
                @if ($class->courses->isEmpty())
                    <h1 class="text-sm mt-4 ms-4">No Available Courses Yet <span><i
                                class="fa-solid fa-heart-crack"></i></span></h1>
                @endif
                @foreach ($class->courses as $course)
                    <div
                        class="bg-white shadow-md p-6 rounded-lg transition duration-300 hover:shadow-lg hover:translate-y-[-5px] mb-4">
                        <h1 class="font-semibold mb-2 text-md">Course Name :</h1>
                        <h1 class="tracking-wider font-bold mb-7 text-zinc-900 text-2xl">
                            {{ $course->name }}</h1>
                        <a href="{{ route('myCourse.show', $course->id) }}"
                            class="py-2 px-6 bg-blue-500 transition duration-200 hover:bg-blue-600 rounded-md text-white">Show
                            Lessons</a>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    @include('layouts.scrollToTop')

</body>

</html>
