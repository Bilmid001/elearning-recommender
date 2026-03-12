# ========================================
# FILE 5: recommender/hybrid.py
# ========================================
"""
Hybrid Recommendation Engine
Combines Content-Based and Collaborative Filtering
"""

import numpy as np
from content_based import ContentBasedRecommender
from collaborative import CollaborativeRecommender

class HybridRecommender:
    def __init__(self, content_weight=0.6, collab_weight=0.4):
        """
        Initialize hybrid recommender
        content_weight: Weight for content-based recommendations (default 0.6)
        collab_weight: Weight for collaborative recommendations (default 0.4)
        """
        self.content_weight = content_weight
        self.collab_weight = collab_weight
        self.content_model = ContentBasedRecommender()
        self.collab_model = CollaborativeRecommender(approach='item')
        
    def normalize_scores(self, recommendations):
        """Normalize scores to 0-1 range"""
        if not recommendations:
            return {}
        
        scores = [rec['score'] for rec in recommendations]
        min_score = min(scores)
        max_score = max(scores)
        
        if max_score == min_score:
            return {rec['course_id']: 0.5 for rec in recommendations}
        
        normalized = {}
        for rec in recommendations:
            normalized[rec['course_id']] = (
                (rec['score'] - min_score) / (max_score - min_score)
            )
        
        return normalized
    
    def get_recommendations(self, user_id, user_interactions, course_df, top_n=10):
        """
        Generate hybrid recommendations
        
        Args:
            user_id: User ID
            user_interactions: DataFrame of user's interaction history
            course_df: DataFrame of all courses
            top_n: Number of recommendations to return
        
        Returns:
            List of recommended course IDs with scores
        """
        print(f"\\nGenerating hybrid recommendations for user {user_id}...")
        
        # Get content-based recommendations
        content_recs = self.content_model.get_user_recommendations(
            user_interactions, course_df, top_n=20
        )
        print(f"  Content-based: {len(content_recs)} recommendations")
        
        # Get collaborative recommendations
        collab_recs = self.collab_model.get_user_recommendations(
            user_id, top_n=20
        )
        print(f"  Collaborative: {len(collab_recs)} recommendations")
        
        # Normalize scores
        content_normalized = self.normalize_scores(content_recs)
        collab_normalized = self.normalize_scores(collab_recs)
        
        # Combine recommendations
        all_courses = set(content_normalized.keys()) | set(collab_normalized.keys())
        
        hybrid_scores = {}
        for course_id in all_courses:
            content_score = content_normalized.get(course_id, 0) * self.content_weight
            collab_score = collab_normalized.get(course_id, 0) * self.collab_weight
            hybrid_scores[course_id] = content_score + collab_score
        
        # Sort and get top N
        sorted_recommendations = sorted(
            hybrid_scores.items(),
            key=lambda x: x[1],
            reverse=True
        )[:top_n]
        
        recommendations = [
            {
                'course_id': course_id,
                'score': score,
                'algorithm': 'hybrid'
            }
            for course_id, score in sorted_recommendations
        ]
        
        print(f"  ✓ Generated {len(recommendations)} hybrid recommendations")
        return recommendations
