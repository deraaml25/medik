<?php

namespace App\Services;

use App\Models\Child;
use App\Models\User;

class AnakAktif
{
    private const SESSION_KEY = 'anak_aktif_id';

    /**
     * Ambil anak aktif milik user dari sesi, atau fallback ke anak pertama.
     *
     * @param  array<int, string>  $with
     */
    public function untuk(User $user, array $with = []): ?Child
    {
        $id = session(self::SESSION_KEY);
        if ($id !== null) {
            $child = Child::with($with)
                ->where('user_id', $user->id)
                ->find($id);

            if ($child) {
                return $child;
            }
        }

        $first = $user->children()
            ->with($with)
            ->orderBy('id')
            ->first();

        if ($first) {
            session([self::SESSION_KEY => $first->id]);
        } else {
            session()->forget(self::SESSION_KEY);
        }

        return $first;
    }

    /**
     * Tetapkan anak aktif di sesi setelah memvalidasi kepemilikan.
     */
    public function pilih(User $user, int $childId): Child
    {
        $child = Child::where('user_id', $user->id)->findOrFail($childId);
        session([self::SESSION_KEY => $child->id]);

        return $child;
    }

    public function hapusSesi(): void
    {
        session()->forget(self::SESSION_KEY);
    }
}
