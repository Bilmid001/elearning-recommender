"""
Manual Training Script
Run this if automated training fails

Usage:
    python scripts/manual_training.py
"""

import sys
import os

# Add parent directory to path
current_dir = os.path.dirname(os.path.abspath(__file__))
parent_dir = os.path.dirname(current_dir)
sys.path.insert(0, parent_dir)

# Now import
import pandas as pd
import numpy as np
import mysql.connector
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics.pairwise import cosine_similarity
import joblib
import time

print("="*60)
print("MANUAL MODEL TRAINING")
print("="*60)

# Step 1: Connect to database
print("\n[1/5] Connecting to database...")
try:
    conn = mysql.connector.connect(
        host='localhost',
        user='root',
        password='',
        database='elearning_db'
    )
    print("✓ Connected")
except Exception as e:
    print(f"✗ Connection failed: {e}")
    print("\nMake sure:")
    print("  1. MySQL is running in XAMPP")
    print("  2. Database 'elearning_db' exists")
    print("  3. You ran the schema.sql file")
    sys.exit(1)

# Step 2: Load data
print("\n[2/5] Loading data...")
try:
    courses_df = pd.read_sql("""
        SELECT c.*, cat.category_name 
        FROM courses c
        LEFT JOIN categories cat ON c.category_id = cat.category_id
    """, conn)
    
    interactions_df = pd.read_sql("""
        SELECT i.*, e.enrollment_id as enrolled
        FROM interactions i
        LEFT JOIN enrollments e ON i.user_id = e.user_id AND i.course_id = e.course_id
    """, conn)
    
    print(f"✓ Loaded {len(courses_df)} courses and {len(interactions_df)} interactions")
except Exception as e:
    print(f"✗ Data loading failed: {e}")
    sys.exit(1)

# Step 3: Train Content-Based Model
print("\n[3/5] Training Content-Based model...")
try:
    # Create content vectors
    courses_df['content'] = (
        courses_df['title'].fillna('') + ' ' +
        courses_df['description'].fillna('') + ' ' +
        courses_df['tags'].fillna('') + ' ' +
        courses_df['category_name'].fillna('')
    )
    
    tfidf = TfidfVectorizer(max_features=500, stop_words='english', ngram_range=(1, 2))
    tfidf_matrix = tfidf.fit_transform(courses_df['content'])
    similarity_matrix = cosine_similarity(tfidf_matrix)
    
    # Save model
    os.makedirs('models', exist_ok=True)
    joblib.dump({
        'tfidf': tfidf,
        'tfidf_matrix': tfidf_matrix,
        'course_ids': courses_df['course_id'].values,
        'similarity_matrix': similarity_matrix
    }, 'models/content_based_model.pkl')
    
    print(f"✓ Content-Based model trained and saved")
    print(f"  Matrix shape: {tfidf_matrix.shape}")
except Exception as e:
    print(f"✗ Content-Based training failed: {e}")

# Step 4: Train Collaborative Model
print("\n[4/5] Training Collaborative model...")
try:
    # Create user-item matrix
    interactions_df['strength'] = 0
    interactions_df.loc[interactions_df['interaction_type'] == 'view', 'strength'] += 1
    interactions_df.loc[interactions_df['interaction_type'] == 'click', 'strength'] += 2
    interactions_df.loc[interactions_df['enrolled'].notna(), 'strength'] += 5
    interactions_df.loc[interactions_df['interaction_type'] == 'complete', 'strength'] += 10
    
    # Normalize
    max_strength = interactions_df['strength'].max()
    if max_strength > 0:
        interactions_df['strength'] = (interactions_df['strength'] / max_strength) * 10
    
    # Pivot
    matrix_df = interactions_df.pivot_table(
        index='user_id',
        columns='course_id',
        values='strength',
        fill_value=0,
        aggfunc='max'
    )
    
    user_item_matrix = matrix_df.values
    item_similarity = cosine_similarity(user_item_matrix.T)
    
    # Save model
    joblib.dump({
        'user_item_matrix': user_item_matrix,
        'similarity_matrix': item_similarity,
        'user_ids': matrix_df.index.values,
        'course_ids': matrix_df.columns.values
    }, 'models/collaborative_model.pkl')
    
    sparsity = 1 - (np.count_nonzero(user_item_matrix) / user_item_matrix.size)
    print(f"✓ Collaborative model trained and saved")
    print(f"  Matrix shape: {user_item_matrix.shape}")
    print(f"  Sparsity: {sparsity:.2%}")
except Exception as e:
    print(f"✗ Collaborative training failed: {e}")

# Step 5: Verify models
print("\n[5/5] Verifying saved models...")
try:
    content_model = joblib.load('models/content_based_model.pkl')
    collab_model = joblib.load('models/collaborative_model.pkl')
    print("✓ Both models verified")
except Exception as e:
    print(f"✗ Verification failed: {e}")

conn.close()

print("\n" + "="*60)
print("TRAINING COMPLETE!")
print("="*60)
print("\nModels saved:")
print("  ✓ models/content_based_model.pkl")
print("  ✓ models/collaborative_model.pkl")
print("\nYou can now use the recommendation system!")
print("\nNext step: Run the Jupyter notebook for visualizations:")
print("  jupyter notebook notebooks/1_model_training.ipynb")
