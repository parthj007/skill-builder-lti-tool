<?php

namespace Database\Seeders;

use App\Models\Course;
use Illuminate\Database\Seeder;

class CourseSeeder extends Seeder
{
    /**
     * A few real AWS Skill Builder course titles, plus a few borrowed from
     * Katalyst's own catalog, so the playground catalog feels like a
     * natural continuation of what a learner sees in Katalyst.
     */
    public function run(): void
    {
        $courses = [
            [
                'slug' => 'aws-cloud-practitioner-essentials',
                'title' => 'AWS Cloud Practitioner Essentials',
                'description' => 'Foundational understanding of AWS Cloud concepts, services, security, architecture, pricing, and support.',
                'category' => 'Cloud Foundations',
                'duration_minutes' => 360,
            ],
            [
                'slug' => 'machine-learning-foundations',
                'title' => 'Machine Learning Foundations',
                'description' => 'Core machine learning concepts and terminology, framed around real AWS use cases.',
                'category' => 'Machine Learning',
                'duration_minutes' => 240,
            ],
            [
                'slug' => 'generative-ai-learning-plan-for-developers',
                'title' => 'Generative AI Learning Plan for Developers',
                'description' => 'A curated learning plan covering generative AI fundamentals and building with foundation models.',
                'category' => 'Generative AI',
                'duration_minutes' => 300,
            ],
            [
                'slug' => 'introduction-to-python-for-data-science',
                'title' => 'Introduction to Python for Data Science',
                'description' => 'Practical Python skills for data analysis, from a Katalyst learner favorite.',
                'category' => 'Data Science',
                'duration_minutes' => 180,
            ],
            [
                'slug' => 'ai-machine-learning-fundamentals-for-telecom',
                'title' => 'AI & Machine Learning Fundamentals for Telecom',
                'description' => 'Applied AI/ML concepts for telecom use cases, from a Katalyst learner favorite.',
                'category' => 'Machine Learning',
                'duration_minutes' => 210,
            ],
            [
                'slug' => 'smarter-support-ai-for-customer-service',
                'title' => 'Smarter Support: AI for Customer Service',
                'description' => 'Using AI to improve customer service workflows, from a Katalyst learner favorite.',
                'category' => 'Applied AI',
                'duration_minutes' => 150,
            ],
        ];

        foreach ($courses as $course) {
            Course::query()->updateOrCreate(['slug' => $course['slug']], $course);
        }
    }
}
