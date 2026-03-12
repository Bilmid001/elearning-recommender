import joblib
import sys
sys.path.insert(0, 'recommender')

# Load models
print("Loading trained models...")
content_model = joblib.load('models/content_based_model.pkl')
collab_model = joblib.load('models/collaborative_model.pkl')

print("\n✓ Content-Based Model:")
print(f"  - TF-IDF Matrix Shape: {content_model['tfidf_matrix'].shape}")
print(f"  - Similarity Matrix Shape: {content_model['similarity_matrix'].shape}")
print(f"  - Number of Courses: {len(content_model['course_ids'])}")

print("\n✓ Collaborative Model:")
print(f"  - User-Item Matrix Shape: {collab_model['user_item_matrix'].shape}")
print(f"  - Number of Users: {len(collab_model['user_ids'])}")
print(f"  - Number of Courses: {len(collab_model['course_ids'])}")

print("\n✓ Models loaded successfully and ready to use!")