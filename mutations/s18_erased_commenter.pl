my $old = <<'OLD';
$name = $comment->commentby ? (string)$comment->get_commentby_name() : '';
OLD
chop $old;
my $new = <<'NEW';
$name = (string)$comment->get_commentby_name() ?: '-';
NEW
chop $new;
s/\Q$old\E/$new/ or die "S18 did not match";
