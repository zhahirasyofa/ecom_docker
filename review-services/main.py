from fastapi import FastAPI, Form
from pydantic import BaseModel
from database import reviews_collection
from fastapi.middleware.cors import CORSMiddleware

app = FastAPI()

app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],  # Mengizinkan semua domain (termasuk localhost Flutter)
    allow_credentials=True,
    allow_methods=["*"],  # Mengizinkan semua method (GET, POST, dll)
    allow_headers=["*"],  # Mengizinkan semua header
)

class Review(BaseModel):
    product_id: int
    review: str
    rating: int
    
# Perbaikan: Mengubah route menjadi "/reviews" (pakai s)
# dan mengubah parameter review_text menjadi review agar sesuai dengan Insomnia
@app.post("/reviews")
def create_review(
    product_id: int = Form(...),
    review: str = Form(...),
    rating: int = Form(...)
):
    
    data = {
        "product_id": product_id,
        "review": review,
        "rating": rating
    }
    
    # 1. Simpan ke MongoDB 
    # (Setelah baris ini, variabel 'data' punya field '_id' tipe ObjectId)
    result = reviews_collection.insert_one(data)
    
    # 2. PERBAIKAN PENTING: Ubah ObjectId menjadi String
    # Tanpa baris ini, akan terjadi Error 500 Internal Server Error
    # data['_id'] = str(data['_id'])

    data['_id'] = str(result.inserted_id)
    
    # 3. Sekarang data aman untuk dikirim balik
    return {
        "success": True,
        "message": "Review created successfully",
        "data": data
    }
    

@app.get("/reviews")
def get_reviews():
    reviews = list(reviews_collection.find({}, {"_id": 0}))
    return {
        "success": True,
        "data": reviews
    }

@app.get("/reviews/{product_id}")
def get_reviews_by_product(product_id: int):

    reviews = list(reviews_collection.find({"product_id": product_id}, {"_id": 0}))
    return {
        "success": True,
        "data": reviews
    }