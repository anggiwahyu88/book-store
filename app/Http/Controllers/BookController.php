<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class BookController extends Controller
{
    public function index()
    {
        return Inertia::render('Home', ['books' => Book::with('publisher')->get()]);
    }

    public function upload()
    {
        return Inertia::render('BookUpload');
    }

    public function show()
    {
        $books = Book::with('publisher')
            ->where('publisher_id', Auth::guard('publisher')->id())
            ->get();

        return Inertia::render('Book', ['books' => $books]);
    }

    public function create(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
        ]);

        $data = $request->all();
        $data['publisher_id'] = Auth::guard('publisher')->id();
        $data['published_date'] = Carbon::today();

        Book::create($data);

        return redirect('/book');
    }

    public function delete(Request $request)
    {
        $book = $this->ownBook($request->id);

        if (Transaction::where('book_id', $book->id)->exists()) {
            return back()->withErrors([
                'book' => 'Tidak dapat dihapus, Sudah ada yang membeli',
            ]);
        }

        $book->delete();

        return redirect('/book');
    }

    public function update($id)
    {
        return Inertia::render('BookUpdate', ['book' => $this->ownBook($id)]);
    }

    public function updateAction(Request $request, $id)
    {
        $this->ownBook($id)->update($request->except(['publisher_id', 'published_date']));

        return redirect('/book');
    }

    private function ownBook($id): Book
    {
        $book = Book::findOrFail($id);

        abort_if($book->publisher_id != Auth::guard('publisher')->id(), 403);

        return $book;
    }
}