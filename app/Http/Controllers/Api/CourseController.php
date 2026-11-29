<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Course;
use Illuminate\Http\JsonResponse;
use App\Models\Academy;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Response;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
class CourseController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        $courses = Course::withCount('students as enrolled_students')->get();

        return response()->json($courses);
    }

    /**
     * Store a newly created resource in storage.
     */
   
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'academy_id' => ['required', 'integer', 'exists:academies,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'capacity' => ['required', 'integer', 'min:1'],
        ]);

        $academy = Academy::findOrFail($validated['academy_id']);

        if ($academy->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'No tienes permiso para crear cursos en esta academia.'
            ], 403);
        }

        $course = $academy->courses()->create($validated);

        return response()->json($course, 201);
    }


    /**
     * Display the specified resource.
     */
    public function show(Course $course): JsonResponse
    {
        $course->loadCount('students as enrolled_students');

        return response()->json($course);
    }

    /**
     * Update the specified resource in storage.
     */
    
    
    public function update(Request $request, Course $course): JsonResponse
    {
        return DB::transaction(function () use ($request, $course) {

            $course = Course::lockForUpdate()->findOrFail($course->id);

            if ($course->academy->user_id !== $request->user()->id) {
                return response()->json([
                    'message' => 'No tienes permiso para modificar este curso.'
                ], 403);
            }

            $validated = $request->validate([
                'name' => ['sometimes', 'required', 'string', 'max:255'],
                'description' => ['nullable', 'string'],
                'start_date' => ['sometimes', 'required', 'date'],
                'end_date' => ['sometimes', 'required', 'date'],
                'capacity' => ['sometimes', 'required', 'integer', 'min:1'],
            ]);

            $startDate = Carbon::parse($validated['start_date'] ?? $course->start_date);
            $endDate = Carbon::parse($validated['end_date'] ?? $course->end_date);

            if ($endDate->lt($startDate)) {
                throw ValidationException::withMessages([
                    'end_date' => 'La fecha de finalización no puede ser anterior a la de inicio.'
                ]);
            }

            if (isset($validated['capacity']) &&
                $validated['capacity'] < $course->students()->count()) {
                return response()->json([
                    'message' => 'La capacidad no puede ser inferior al número de estudiantes matriculados.'
                ], 409);
            }

            $course->update($validated);

            return response()->json($course, 200);
        });
    }


    /**
     * Remove the specified resource from storage.
     */
    
    public function destroy(Request $request, Course $course): Response
    {
        if ($course->academy->user_id !== $request->user()->id) {
            abort(403, 'No tienes permiso para eliminar este curso.');
        }

        $course->delete();

        return response()->noContent();
    }

        public function students(Course $course): JsonResponse
    {
        $students = $course->students()->get();

        return response()->json($students, 200);
    }

    
    public function enroll(Request $request, Course $course, Student $student): JsonResponse
    {
        return DB::transaction(function () use ($request, $course, $student) {

            $course = Course::lockForUpdate()->findOrFail($course->id);

            if ($course->academy->user_id !== $request->user()->id) {
                return response()->json([
                    'message' => 'No tienes permiso para matricular estudiantes en este curso.'
                ], 403);
            }

            if ($course->students()->where('students.id', $student->id)->exists()) {
                return response()->json([
                    'message' => 'El estudiante ya está matriculado en este curso.'
                ], 409);
            }

            if ($course->students()->count() >= $course->capacity) {
                return response()->json([
                    'message' => 'El curso no tiene plazas disponibles.'
                ], 409);
            }

            $course->students()->attach($student->id, [
                'enrolled_at' => now(),
            ]);

            return response()->json([
                'message' => 'Estudiante matriculado correctamente.'
            ], 201);
        });
    }


    public function unenroll(Request $request, Course $course, Student $student): JsonResponse
    {
        if ($course->academy->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'No tienes permiso para desmatricular estudiantes de este curso.'
            ], 403);
        }

        if (!$course->students()->where('students.id', $student->id)->exists()) {
            return response()->json([
                'message' => 'El estudiante no está matriculado en este curso.'
            ], 404);
        }

        $course->students()->detach($student->id);

        return response()->json([
            'message' => 'Estudiante desmatriculado correctamente.'
        ], 200);
    }
}
