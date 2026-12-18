<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Faq;
use App\Models\Setting;
use App\Models\Testimonial;
use Illuminate\Support\Carbon;

class HomeController extends Controller
{
    public function index()
    {
        // The home page leads with the courses the owner ticked as
        // featured. The flag was stored and shown in the form but never
        // read by any query, so a new course never appeared here unless
        // it happened to be one of the first three by position.
        $courses = Course::featured()->get();
        $testimonials = Testimonial::where('published', true)->orderBy('position')->take(6)->get();
        $faqs = Faq::where('published', true)->orderBy('position')->get();

        $batchDate = $this->batchDate();

        $brokers = json_decode(Setting::get('brokers', '[]') ?: '[]', true) ?: [];

        return view('public.home', [
            'courses' => $courses,
            'testimonials' => $testimonials,
            'faqs' => $faqs,
            'batchDate' => $batchDate,
            'brokers' => array_values(array_filter($brokers, fn ($b) => ! empty($b['enabled']))),
        ]);
    }

    public static function batchDate(): ?Carbon
    {
        $tz = Setting::get('batch.timezone', 'Asia/Dhaka');
        $date = Setting::get('batch.date');

        if (! $date) {
            return null;
        }

        return Carbon::parse($date, $tz)->timezone($tz);
    }
}
